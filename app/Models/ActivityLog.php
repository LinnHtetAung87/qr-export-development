<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
class ActivityLog extends Model {
    protected $fillable = ['user_id', 'action', 'description', 'ip'];
    public function user() { return $this->belongsTo(User::class); }
    public static function record(string $action, ?string $description = null): void {
        try {
            static::create([
                'user_id' => Auth::id(),
                'action' => $action,
                'description' => $description,
                'ip' => request() ? request()->ip() : null,
            ]);
        } catch (\Throwable $e) {
            // Logging must never break the main action.
        }
    }
}
