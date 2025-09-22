<?php

namespace App\Models;

use App\Models\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


/**
 * Type:
 * - 1: SINoALICE GvG Ranking Track
 * - 2: SINoALICE GvG Notify
 * - 3: PJSK Player Chart Track `({user_id})`
 * - 4: PJSK Player Event Ranking Track `({user_id})`
 * - 5: PJSK Mst Track `(0)`
 * - 6: D4DJ Player Chart Track `({server_type}-{user_id})`
 * - 7: D4DJ Event Ranking Track `({server_type}-{user_id})`
 */
enum SubscriptionType:int {
    case SINoALICE_GvG_Ranking_Track = 1;
    case SINoALICE_GvG_Notify = 2;
    case PJSK_Player_Chart_Track = 3;
    case PJSK_Player_Event_Ranking_Track = 4;
    case PJSK_Mst_Track = 5;
    case D4DJ_Player_Chart_Track = 6;
    case D4DJ_Event_Ranking_Track = 7;
    case D4DJ_Mst_Track = 8;
}

class Subscription extends Model
{
    use SoftDeletes;
    protected $table = 'deachsword.subscriptions';
    const CREATED_AT = 'createdTime';
    const UPDATED_AT = 'updatedTime';
    const DELETED_AT = 'deletedTime';

    protected $fillable = ['otype', 'otarget', 'ofrom'];

}