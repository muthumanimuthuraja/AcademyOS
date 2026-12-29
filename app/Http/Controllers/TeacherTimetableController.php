<?php
namespace App\Http\Controllers;
use App\Models\Tenant;
use App\Services\MockPdfExcelWriter;
use App\Services\StaffRoles;
use App\Services\TeacherTimetable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use ZipArchive;

/** Yearly teacher timetable master (school-fixed for one year). */
class TeacherTimetableController
{
    private function actor(Request $request, Tenant $tenant): array {
        $actor = StaffRoles::actor($request, $tenant->id);
        $staff = $actor['staff'];
        abort_unless($actor['full'] || $staff, 403, 'Yearly timetable is for admin and linked staff only.');
        return [$staff, $actor['full'],
            $actor['full'] || (bool)($staff->is_schedule_creator ?? false)];
    }
    private function staffList(int $tenantId) {
        return DB::table('staff_members')->where('tenant_id',$tenantId)
            ->where('status','active')->orderBy('emp_id')
            ->get(['id','emp_id','name','department','is_schedule_creator','user_id']);
    }

    public function index(Request $request, Tenant $tenant)
    {
        [$staff,$isAdmin,$canEdit] = $this->actor($request,$tenant);
        $weekday = (int)$request->query('weekday', 1);
        if (!isset(TeacherTimetable::WEEKDAYS[$weekday])) $weekday = 1;
        return response()->view('staff.yearly-timetable', [
            'tenant'=>$tenant,'weekday'=>$weekday,'canEdit'=>$canEdit,'isAdmin'=>$isAdmin,
            'allStaff'=>!$canEdit&&$staff?$this->staffList($tenant->id)->where('id',(int)$staff->id)->values():$this->staffList($tenant->id), // faculty-own-only-v29
            'map'=>!$canEdit&&$staff?array_intersect_key(TeacherTimetable::forWeekday($tenant->id,$weekday),[(int)$staff->id=>true]):TeacherTimetable::forWeekday($tenant->id,$weekday),
            'periods'=>TeacherTimetable::PERIODS,'weekdays'=>TeacherTimetable::WEEKDAYS,
        ])->header('Cache-Control','private, no-store');
    }

    public function saveCell(Request $request, Tenant $tenant)
    {
        [,, $canEdit] = $this->actor($request,$tenant);
        abort_unless($canEdit,403,'Only Owner/Administrator/site admin and Schedule Creators can edit the yearly timetable.');
        $input = $request->validate([
            'staff_member_id'=>'required|integer','weekday'=>['required',Rule::in(array_keys(TeacherTimetable::WEEKDAYS))],
            'period_key'=>['required',Rule::in(TeacherTimetable::periodKeys())],
            'status'=>['required',Rule::in(['free','busy','invigilation'])],
            'label'=>'nullable|string|max:120']);
        abort_unless(DB::table('staff_members')->where('tenant_id',$tenant->id)
            ->where('id',$input['staff_member_id'])->exists(),422,'Unknown staff.');
        TeacherTimetable::setCell($tenant->id,(int)$input['staff_member_id'],(int)$input['weekday'],
            $input['period_key'],$input['status'],$input['label'] ?? null,$request->user()->id);
        return redirect()->route('tenant.schedule.yearly',[$tenant,'weekday'=>$input['weekday']])
            ->with('status','Yearly timetable cell saved.');
    }

    public function copyDay(Request $request, Tenant $tenant)
    {
        [,, $canEdit] = $this->actor($request,$tenant);
        abort_unless($canEdit,403);
        $input = $request->validate([
            'from_weekday'=>['required',Rule::in(array_keys(TeacherTimetable::WEEKDAYS))],
            'to_weekdays'=>'required|array|min:1','to_weekdays.*'=>Rule::in(array_keys(TeacherTimetable::WEEKDAYS))]);
        $rows = DB::table('teacher_yearly_timetable')->where('tenant_id',$tenant->id)
            ->where('weekday',$input['from_weekday'])->get();
        DB::transaction(function () use ($tenant,$input,$rows,$request) {
            foreach ($input['to_weekdays'] as $to) {
                if ((int)$to === (int)$input['from_weekday']) continue;
                DB::table('teacher_yearly_timetable')->where('tenant_id',$tenant->id)
                    ->where('weekday',$to)->delete();
                foreach ($rows as $r) TeacherTimetable::setCell($tenant->id,$r->staff_member_id,
                    (int)$to,$r->period_key,$r->status,$r->label,$request->user()->id);
            }
        });
        return back()->with('status','Copied '.TeacherTimetable::WEEKDAYS[$input['from_weekday']]
            .' yearly timetable to selected day(s).');
    }

    public function download(Request $request, Tenant $tenant, MockPdfExcelWriter $writer)
    {
        [$staff,$isAdmin,$canEdit]=$this->actor($request,$tenant);
        $headers = array_merge(['Emp ID','Name','Weekday'], TeacherTimetable::columnLabels());
        $rows = [];
        foreach ((!$canEdit&&$staff?$this->staffList($tenant->id)->where('id',(int)$staff->id):$this->staffList($tenant->id)) as $s) {
            foreach (TeacherTimetable::WEEKDAYS as $wd=>$dayName) {
                $map = TeacherTimetable::forWeekday($tenant->id,$wd)[$s->id] ?? [];
                $row = [$s->emp_id,$s->name,$dayName];
                foreach (TeacherTimetable::periodKeys() as $key) {
                    $r = $map[$key] ?? null;
                    $row[] = !$r || $r->status==='free' ? 'FREE'
                        : strtoupper($r->status).($r->label ? ': '.$r->label : '');
                }
                $rows[] = $row;
            }
        }
        return response($writer->bytesFromRows($headers,$rows,'Yearly Timetable'),200,[
            'Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition'=>'attachment; filename="yearly-teacher-timetable.xlsx"',
            'Cache-Control'=>'private, no-store']);
    }

    public function upload(Request $request, Tenant $tenant)
    {
        [,, $canEdit] = $this->actor($request,$tenant);
        abort_unless($canEdit,403);
        $file = $request->validate(['file'=>'required|file|max:5120'])['file'];
        $ext = strtolower($file->getClientOriginalExtension());
        abort_unless(in_array($ext,['csv','xlsx'],true),422,'Upload Excel (.xlsx) or CSV.');
        $csv = $ext === 'xlsx' ? $this->xlsxToCsv($file->getRealPath()) : $file->get();
        $lines = preg_split('/\r\n|\r|\n/', trim($csv)) ?: [];
        if (!$lines) throw ValidationException::withMessages(['file'=>'File is empty.']);
        $header = array_map(fn ($h)=>strtolower(trim((string)$h)), str_getcsv(array_shift($lines)));
        $empIdx = array_search('emp id',$header,true);
        $dayIdx = array_search('weekday',$header,true);
        if ($empIdx===false || $dayIdx===false)
            throw ValidationException::withMessages(['file'=>'Missing Emp ID / Weekday columns. Download the template first.']);
        $periodIdx = [];
        foreach (TeacherTimetable::PERIODS as $key=>$p) {
            foreach ($header as $i=>$h) {
                if ($h === strtolower($p[0].' '.$p[1]) || $h === strtolower($key)) $periodIdx[$key]=$i;
            }
        }
        $byEmp = $this->staffList($tenant->id)->keyBy(fn ($s)=>strtoupper($s->emp_id));
        $dayByName = array_flip(array_map('strtolower',TeacherTimetable::WEEKDAYS));
        $done=0; $errors=[];
        foreach ($lines as $i=>$line) {
            if (trim($line)==='') continue;
            $cells = str_getcsv($line);
            $emp = strtoupper(trim((string)($cells[$empIdx]??'')));
            $day = strtolower(trim((string)($cells[$dayIdx]??'')));
            if (!isset($byEmp[$emp])) { $errors[]='Row '.($i+2).": unknown Emp ID $emp"; continue; }
            if (!isset($dayByName[$day])) { $errors[]='Row '.($i+2).": unknown weekday $day"; continue; }
            foreach ($periodIdx as $key=>$idx) {
                $v = trim((string)($cells[$idx]??''));
                if ($v==='' || strcasecmp($v,'FREE')===0) {
                    TeacherTimetable::setCell($tenant->id,$byEmp[$emp]->id,$dayByName[$day],$key,'free',null,$request->user()->id);
                } elseif (preg_match('/\A(INVIGILATION|BUSY)\s*:?\s*(.*)\z/i',$v,$m)) {
                    TeacherTimetable::setCell($tenant->id,$byEmp[$emp]->id,$dayByName[$day],$key,
                        strtolower($m[1]),$m[2]!==''?$m[2]:null,$request->user()->id);
                } else { // plain class label = busy
                    TeacherTimetable::setCell($tenant->id,$byEmp[$emp]->id,$dayByName[$day],$key,'busy',$v,$request->user()->id);
                }
            }
            $done++;
        }
        return back()->with('status',"Yearly timetable import: $done row(s) applied."
            .($errors ? ' Errors: '.implode('; ',array_slice($errors,0,10)) : ''));
    }

    /** Minimal XLSX reader (inline + shared strings), columns A-Q+. */
    private function xlsxToCsv(string $path): string
    {
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::RDONLY) !== true)
            throw ValidationException::withMessages(['file'=>'Choose a valid Excel .xlsx workbook.']);
        $shared = [];
        if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $doc = simplexml_load_string($xml);
            foreach ($doc->si as $si) {
                $t=''; foreach ($si->xpath('.//*[local-name()="t"]') as $n) $t.=(string)$n;
                $shared[]=$t;
            }
        }
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($sheet === false) throw ValidationException::withMessages(['file'=>'First sheet not found.']);
        $doc = simplexml_load_string($sheet);
        $stream = fopen('php://temp','w+');
        foreach ($doc->sheetData->row as $row) {
            $values = array_fill(0,20,'');
            foreach ($row->c as $c) {
                $ref = (string)$c['r'];
                if (!preg_match('/\A([A-Z]+)\d+\z/',$ref,$m)) continue;
                $col=0; foreach (str_split($m[1]) as $ch) $col=$col*26+(ord($ch)-64);
                $type=(string)$c['t'];
                if ($type==='inlineStr') { $v=''; foreach ($c->xpath('.//*[local-name()="t"]') as $n) $v.=(string)$n; }
                elseif ($type==='s') $v=$shared[(int)$c->v] ?? '';
                else $v=(string)($c->v ?? '');
                $values[$col-1]=$v;
            }
            if (implode('',$values)!=='') fputcsv($stream,$values,',','"','');
        }
        rewind($stream); $csv=stream_get_contents($stream); fclose($stream); $zip->close();
        return $csv;
    }
}
