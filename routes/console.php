<?php
use Illuminate\Support\Facades\Artisan;
Artisan::command('academyos:about', function () {
    $this->comment('AcademyOS Stage 1 tenancy foundation');
});
