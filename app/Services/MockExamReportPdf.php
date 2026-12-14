<?php
namespace App\Services;
use Dompdf\Dompdf; use Dompdf\Options;
use Illuminate\Support\Carbon;
/** A4 exam report PDF from Total Results data. Non-participants excluded unless ticked. */
class MockExamReportPdf {
 public function download(string $track, object $exam, array $options = []) {
  $data = app(MockTotalResults::class)->build($track, $exam, !empty($options['include_earlier']));
  $opts = array_merge(['include_non_participants'=>false,'subject_detail'=>true,'hardest'=>true,'most_omitted'=>true], $options);
  $participants = array_values(array_filter($data['rows'], fn($r)=>$r['status']!=='absent'));
  $non = array_values(array_filter($data['rows'], fn($r)=>$r['status']==='absent'));
  $html = view('mock-tests.exam-report-pdf', array_merge($data, [
   'track'=>$track,'exam'=>$exam,'options'=>$opts,'participants'=>$participants,'nonParticipants'=>$non,
   'generated'=>Carbon::now('Asia/Kolkata')->format('d-m-Y h:i A').' IST',
  ]))->render();
  $pdf = new Dompdf(new Options(['isRemoteEnabled'=>false,'isPhpEnabled'=>false,'isJavascriptEnabled'=>false,'defaultFont'=>'DejaVu Sans']));
  $pdf->loadHtml($html,'UTF-8'); $pdf->setPaper('A4','landscape'); $pdf->render();
  $date = $data['exam_date'] ? Carbon::parse($data['exam_date'])->format('Y-m-d') : Carbon::now('Asia/Kolkata')->format('Y-m-d');
  $name = strtolower(preg_replace('/[^A-Za-z0-9]+/','-',strtoupper($track).'-'.$exam->title)).'-'.$date.'-report.pdf';
  return response($pdf->output(),200,['Content-Type'=>'application/pdf',
   'Content-Disposition'=>'attachment; filename="'.$name.'"','Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
 }
 public static function htmlForTest(string $track, object $exam, array $options=[]): string {
  $data=app(MockTotalResults::class)->build($track,$exam,!empty($options['include_earlier']));
  $opts=array_merge(['include_non_participants'=>false,'subject_detail'=>true,'hardest'=>true,'most_omitted'=>true],$options);
  return view('mock-tests.exam-report-pdf',array_merge($data,['track'=>$track,'exam'=>$exam,'options'=>$opts,
   'participants'=>array_values(array_filter($data['rows'],fn($r)=>$r['status']!=='absent')),
   'nonParticipants'=>array_values(array_filter($data['rows'],fn($r)=>$r['status']==='absent')),
   'generated'=>Carbon::now('Asia/Kolkata')->format('d-m-Y h:i A').' IST']))->render();
 }
}
