<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TaskListTemplateItem extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'template_id',
        'title',
        'description',
        'priority',
        'order',
    ];

    public function template()
    {
        return $this->belongsTo(TaskListTemplate::class, 'template_id');
    }
}
