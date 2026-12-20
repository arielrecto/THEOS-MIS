<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    use HasFactory;


    protected $fillable = [
        'title',
        'description',
        'classroom_id',
        'file_dir',
        'posted_by',
    ];


    public function classroom (){
        return $this->belongsTo(Classroom::class);
    }

    public function postedBy()
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    /** Who to show as the author: the admin who posted it, otherwise the classroom's teacher. */
    public function getAuthorAttribute(): ?User
    {
        return $this->postedBy ?? $this->classroom?->teacher;
    }

    public function attachments()
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function comments()
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

}
