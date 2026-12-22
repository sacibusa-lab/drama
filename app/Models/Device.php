<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Device extends Model {
    protected $table = 'user_devices';
    protected $fillable = ['user_id','device_uid','platform','device','name','app_version','app_build','is_physical','is_physical_device','last_seen_at','ip_address','login_method','brand','model','device_name','os_version','system_name'];
    protected $casts = ['is_physical' => 'boolean','is_physical_device' => 'boolean','last_seen_at' => 'datetime'];
}
