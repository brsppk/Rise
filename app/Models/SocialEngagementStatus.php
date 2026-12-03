<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SocialEngagementStatus extends Model
{
    protected $fillable = ['social_engagement_id', 'status', 'comments', 'user_id'];

    public function engagement()
    {
        return $this->belongsTo(SocialEngagement::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
