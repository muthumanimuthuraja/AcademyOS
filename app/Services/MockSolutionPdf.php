<?php
namespace App\Services;
use Dompdf\Dompdf; use Dompdf\Options;
/** Download Solution PDF.
 * Uploaded solutions PDF is served as-is. Uploaded DOCX (or no document,
 * e.g. GT-09/GT-10) generates a PDF from stored questions/answers/solutions
 * in original order, images embedded, LaTeX shown as text. */
class MockSolutionPdf {
    public function download(string $track,object $mock) {
        $settings=app(MockExamSettings::class)->get($mock);
        $path=$settings['solutions_path']??null;
        if($path){
            $full=storage_path('app/private/'.ltrim($path,'/'));
            if(is_file($full) && str_ends_with(strtolower($full),'.pdf')){
                return response()->file($full,['Content-Type'=>'application/pdf',
                    'Content-Disposition'=>'attachment; filename="'.($settings['solutions_name']?:$track.'-solutions.pdf').'"',
                    'Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
            }
        }
        $questions=json_decode($mock->questions,true)?:[];
        $html='<h1>'.e($mock->title).' — Solutions</h1>';
        foreach($questions as $i=>$q){
            $n=$q['source_number']??($i+1);
            $html.='<div style="margin:0 0 18px"><p><strong>Q'.$n.'. ('.e($q['subject']??'').')</strong></p>'
                .'<div>'.$this->rich($q,'question').'</div>';
            if(($q['kind']??'')==='mcq'){
                $html.='<ol type="A">';
                foreach(['a','b','c','d'] as $l) $html.='<li>'.$this->rich($q,'option_'.$l).'</li>';
                $html.='</ol>';
            }
            $html.='<p><strong>Answer: '.e($q['answer']??'').'</strong></p><div>'.$this->rich($q,'solution').'</div></div>';
        }
        $pdf=new Dompdf(new Options(['isRemoteEnabled'=>false,'isPhpEnabled'=>false,'defaultFont'=>'DejaVu Sans']));
        $pdf->loadHtml('<html><head><meta charset="utf-8"><style>body{font-family:"DejaVu Sans",sans-serif;font-size:12px}img{max-width:100%}table{border-collapse:collapse}td,th{border:1px solid #999;padding:4px}</style></head><body>'.$html.'</body></html>','UTF-8');
        $pdf->setPaper('A4'); $pdf->render();
        return response($pdf->output(),200,['Content-Type'=>'application/pdf',
            'Content-Disposition'=>'attachment; filename="'.$track.'-mock-'.$mock->id.'-solutions.pdf"',
            'Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
    }
    private function rich(array $q,string $field): string {
        $html=$q[$field.'_html']??null;
        if(!$html) return nl2br(e($q[$field]??''));
        // Embed local mock-asset images as data URIs for Dompdf.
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
