<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SocialEngagementDocument extends Model
{
    protected $fillable = ['social_engagement_id', 'type', 'original_name', 'file_path'];

    public function engagement()
    {
        return $this->belongsTo(SocialEngagement::class);
    }
}
