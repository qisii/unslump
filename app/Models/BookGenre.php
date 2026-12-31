<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookGenre extends Model
{
    protected $table = 'book_genre';
    protected $fillable = ['book_id', 'genre_id'];
    public $timestamps = false;

    public function genre(){
        return $this->belongsTo(Genre::class,);
    }

    public function book(){
        return $this->belongsTo(Book::class);
    }
}
