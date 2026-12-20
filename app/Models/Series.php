<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Series extends Model {
    protected $table = 'series';
    protected $fillable = ['title','slug','synopsis','poster','featured_image','logo','is_premium','is_featured','is_dubbed','status','content_rating','free_episodes','views','likes','episode_price','meta_title','meta_keywords','meta_description','plot_tags','languages','title_translations','synopsis_translations'];
    protected $casts = ['is_premium'=>'boolean','is_featured'=>'boolean','is_dubbed'=>'boolean','plot_tags'=>'array','languages'=>'array','title_translations'=>'array','synopsis_translations'=>'array'];
    public function categories(){ return $this->belongsToMany(Category::class,'category_series','series_id','category_id'); }
    public function episodes(){ return $this->hasMany(Episode::class)->orderBy('number'); }
    public function getPosterUrlAttribute(){ return $this->poster ? (str_starts_with($this->poster,'http') ? $this->poster : asset($this->poster)) : asset('images/default-avatar.jpg'); }
    public function getFeaturedImageUrlAttribute(){ return $this->featured_image ? (str_starts_with($this->featured_image,'http') ? $this->featured_image : asset($this->featured_image)) : $this->poster_url; }
    public function genresList(): array { return $this->categories->pluck('name')->all(); }
}