<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    // Jawaban benar tidak ikut ter-serialize ke view/JSON peserta.
    protected $hidden = ['correct'];

    public function options(): array
    {
        return ['a' => $this->option_a, 'b' => $this->option_b, 'c' => $this->option_c, 'd' => $this->option_d];
    }
}
