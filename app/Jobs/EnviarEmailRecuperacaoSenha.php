<?php

namespace App\Jobs;

use App\Mail\RecuperSenhaMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class EnviarEmailRecuperacaoSenha implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $name,
         public string $link

     )
    {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $myUserMail = "bartolomeusebastiaos566@gmail.com";
        Mail::to($myUserMail)->send(new RecuperSenhaMail(
            $this->name,
            $this->link
        ));

    }
}
