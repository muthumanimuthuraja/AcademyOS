<?php
namespace App\Services;
use Dompdf\Dompdf;
use Dompdf\Options;
/** Per-set answer key + solutions for admin/faculty (JEE).
 *  Reuses JeeMockPaper::forSet() with the mock seed exactly as student
 *  attempts do, so the set order/option order/answers match the paper a
 *  student in that set actually saw. */
class MockSetAnswerKey
{
    public function paperForSet(object $mock, string $set): array
    {
        $questions = json_decode($mock->questions, true, flags: JSON_THROW_ON_ERROR);
        return app(JeeMockPaper::class)->forSet($questions, $set, $mock->seed);
    }
    public function html(object $mock, ?string $set = null): string
    {
        $sets = $set ? [$set] : ['A','B','C','D','E'];
        $html = '';
        foreach ($sets as $s) {
            $html .= '<h1>'.e($mock->title).' — Set '.$s.' answer key &amp; solutions</h1>';
            foreach ($this->paperForSet($mock, $s) as $i => $q) {
                $n = $q['source_number'] ?? ($i + 1);
                $html .= '<div style="margin:0 0 18px"><p><strong>Q'.($i + 1).' (paper Q'.$n.') · '.e($q['subject'] ?? '').'</strong></p>'
                    .'<div>'.$this->rich($q,'question').'</div>';
                if (($q['kind'] ?? '') === 'mcq') {
                    $html .= '<ol type="A">';
                    foreach (['A','B','C','D'] as $l) $html .= '<li>'.($q['options_html'][$l] ?? $q['options'][$l] ?? '').'</li>';
                    $html .= '</ol>';
                }
                $html .= '<p><strong>Answer: '.e($q['answer'] ?? '').'</strong></p><div>'.$this->rich($q,'solution').'</div></div>';
            }
        }
        return $html;
    }
    public function download(object $mock, ?string $set = null)
    {
        $pdf = new Dompdf(new Options(['isRemoteEnabled'=>false,'isPhpEnabled'=>false,'defaultFont'=>'DejaVu Sans']));
        $pdf->loadHtml('<html><head><meta charset="utf-8"><style>body{font-family:"DejaVu Sans",sans-serif;font-size:12px}img{max-width:100%}table{border-collapse:collapse}td,th{border:1px solid #999;padding:4px}</style></head><body>'.$this->html($mock,$set).'</body></html>','UTF-8');
        $pdf->setPaper('A4'); $pdf->render();
        $name = 'jee-mock-'.$mock->id.'-set-'.($set ?? 'ABCDE').'-answer-key.pdf';
        return response($pdf->output(),200,['Content-Type'=>'application/pdf',
            'Content-Disposition'=>'attachment; filename="'.$name.'"','Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
    }
    private function rich(array $q, string $field): string
    {
        $html = $q[$field.'_html'] ?? null;
        if (!$html) return nl2br(e($q[$field] ?? ''));
        return preg_replace_callback('/src="(\/mock-assets\/[^"]+)"/',function($m){
            $url=$m[1]; $file=null;
            if(preg_match('#^/mock-assets/(gt01|gt02|gt03|gt04|gt05|gt06|gt07|gt08|gt09|gt10|gt11|gt12|gt13|gt14|gt15|gt16|gt17|fpot1|fpot2)/(jee|neet)/([A-Za-z0-9_.-]+)(?:\?v=\d+)?$#',$url,$x))
                $file=resource_path('question-banks/'.$x[1].'/media/'.$x[2].'/'.$x[3]);
            elseif(preg_match('#^/mock-assets/(\d+)/([0-9a-f-]{36})/([A-Za-z0-9_.-]+)$#i',$url,$x))
                $file=storage_path('app/private/mock-question-assets/'.$x[1].'/'.$x[2].'/'.$x[3]);
            if($file&&is_file($file)){
                $mime=mime_content_type($file)?:'image/png';
                return 'src="data:'.$mime.';base64,'.base64_encode(file_get_contents($file)).'"';
            }
            return 'src="" alt="[Image]"';
        },MockRichContent::sanitize($html));
    }
}
