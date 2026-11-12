<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use App\Models\Branch;


class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'firstname',
        'lastname',
        'email',
        'phone',
        'password',
        'email_verified_at',
        'preferred_branch_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function FullName()
    {
        return $this->firstname . " " . $this->lastname;
    }

    public function pharmacyStaff()
    {
        // Users with explicit pharmacy-related permissions
        $pharmacyPermissions = ['read-pharmacy', 'create-pharmacy', 'update-pharmacy', 'delete-pharmacy'];
        $usersWithPharmacyAccess = \Illuminate\Support\Facades\DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->join('model_has_permissions', 'model_has_permissions.model_type', '=', 'users.model_type')
            ->join('permissions', 'permissions.id', '=', 'model_has_permissions.permission_id')
            ->whereIn('permissions.name', $pharmacyPermissions)
            ->pluck('user_id');

        // Users with a staff profile (pharmacy staff)
        $staffUsers = \App\Models\StaffProfile::where('is_pharmacy', true)->pluck('user_id');

        // Users with branch-scoped pharmacy access
        $branchUsers = \Illuminate\Support\Facades\DB::table('branch_user')
            ->join('branches', 'branches.id', '=', 'branch_user.branch_id')
            ->pluck('user_id');

        // Merge all pharmacy-accessible staff
        $pharmacyUserIds = $usersWithPharmacyAccess
            ->merge($staffUsers)
            ->merge($branchUsers)
            ->unique()
            ->values();

        if ($pharmacyUserIds->isEmpty()) {
            // Fallback: any staff member with an assigned branch
            return \App\Models\User::whereHas('staffProfile')->get();
        }

        return \App\Models\User::whereIn('id', $pharmacyUserIds->all())->get();
    }

    public function patient()
    {
        return $this->hasOne(Patient::class);
    }

    public function radiologistProfile()
    {
        return $this->hasOne(RadiologistProfile::class);
    }

    public function staffProfile()
    {
        return $this->hasOne(\App\Models\StaffProfile::class);
    }

    public function nok()
    {
        return $this->hasOne(NextOfKin::class, 'patient_id');
    }

    public function branches()
    {
        return $this->belongsToMany(Branch::class);
    }

    protected static function booted(): void
    {
        static::created(function (User $user) {
            // Skip during seeding — seeders handle their own branch assignment
            if (app()->runningInConsole()) {
                return;
            }

            $defaultBranch = Branch::where('is_active', true)->first()
                ?? Branch::first();

            if ($defaultBranch) {
                $user->branches()->syncWithoutDetaching([$defaultBranch->id]);
            }
        });
    }
    protected $appends = ['last_message', 'last_message_time'];

    public function getLastMessageAttribute()
    {
        $message = Message::where(function ($query) {
            $query->where('sender_id', $this->id)
                ->where('receiver_id', auth()->id());
        })->orWhere(function ($query) {
            $query->where('sender_id', auth()->id())
                ->where('receiver_id', $this->id);
        })->latest()->first();

        return $message ? $message->content : null;
    }

    public function getLastMessageTimeAttribute()
    {
        $message = Message::where(function ($query) {
            $query->where('sender_id', $this->id)
                ->where('receiver_id', auth()->id());
        })->orWhere(function ($query) {
            $query->where('sender_id', auth()->id())
                ->where('receiver_id', $this->id);
        })->latest()->first();

        return $message ? $message->created_at->diffForHumans() : null;
    }
}
