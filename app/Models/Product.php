<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class Product extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'sku',
        'barcode',
        'description',
        'specifications',
        'category_id',
        'type',
        'unit',
        'cost_price',
        'selling_price',
        'wholesale_price',
        'tax_rate',
        'current_stock',
        'minimum_stock',
        'maximum_stock',
        'reorder_point',
        'reorder_quantity',
        'lead_time_days',
        'safety_stock',
        'is_mrp_enabled',
        'demand_forecast',
        'demand_variance',
        'supplier_lead_time',
        'carrying_cost_rate',
        'ordering_cost',
        'weight',
        'dimensions_length',
        'dimensions_width',
        'dimensions_height',
        'color',
        'material',
        'brand',
        'model',
        'is_active',
        'is_featured',
        'is_trackable',
        'status',
        'images',
        'documents',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'slug',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'cost_price' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'wholesale_price' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'current_stock' => 'integer',
        'minimum_stock' => 'integer',
        'maximum_stock' => 'integer',
        'reorder_point' => 'integer',
        'reorder_quantity' => 'integer',
        'lead_time_days' => 'integer',
        'safety_stock' => 'integer',
        'is_mrp_enabled' => 'boolean',
        'demand_forecast' => 'integer',
        'demand_variance' => 'decimal:2',
        'supplier_lead_time' => 'integer',
        'carrying_cost_rate' => 'decimal:2',
        'ordering_cost' => 'decimal:2',
        'weight' => 'decimal:2',
        'dimensions_length' => 'decimal:2',
        'dimensions_width' => 'decimal:2',
        'dimensions_height' => 'decimal:2',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'is_trackable' => 'boolean',
        'images' => 'array',
        'documents' => 'array',
    ];

    /**
     * Activity log options
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'name', 'sku', 'current_stock', 'status', 'selling_price', 
                'cost_price', 'is_active', 'reorder_point'
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('product')
            ->setDescriptionForEvent(fn(string $eventName) => "Product {$eventName}")
            ->logFillable();
    }

    /**
     * Boot the model
     */
    protected static function boot()
    {
        parent::boot();

        // Clear cache when product is updated
        static::saved(function ($product) {
            Cache::forget("product_{$product->id}");
            Cache::forget("product_sku_{$product->sku}");
        });

        static::deleted(function ($product) {
            Cache::forget("product_{$product->id}");
            Cache::forget("product_sku_{$product->sku}");
        });
    }

    /**
     * Get the product's category
     */
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Get the user who created this product
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user who last updated this product
     */
    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Get production orders for this product
     */
    public function productionOrders()
    {
        return $this->hasMany(ProductionOrder::class);
    }

    /**
     * Get order items for this product
     */
    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Check if product is in stock
     */
    public function isInStock(): bool
    {
        return $this->current_stock > 0;
    }

    /**
     * Check if product needs reordering
     */
    public function needsReorder(): bool
    {
        return $this->current_stock <= $this->reorder_point;
    }

    /**
     * Check if product is low on stock
     */
    public function isLowStock(): bool
    {
        return $this->current_stock <= $this->minimum_stock;
    }

    /**
     * Get stock status
     */
    public function getStockStatus(): string
    {
        if ($this->current_stock <= 0) {
            return 'out_of_stock';
        } elseif ($this->current_stock <= $this->minimum_stock) {
            return 'low_stock';
        } elseif ($this->current_stock <= $this->reorder_point) {
            return 'reorder_needed';
        } else {
            return 'in_stock';
        }
    }

    /**
     * Calculate reorder quantity using MRP
     */
    public function calculateReorderQuantity(): int
    {
        if (!$this->is_mrp_enabled) {
            return $this->reorder_quantity;
        }

        // Economic Order Quantity (EOQ) calculation
        $annualDemand = $this->demand_forecast * 12; // Convert monthly to annual
        $carryingCost = $this->carrying_cost_rate / 100; // Convert percentage to decimal
        
        if ($carryingCost <= 0 || $this->cost_price <= 0) {
            return $this->reorder_quantity;
        }

        $eoq = sqrt((2 * $annualDemand * $this->ordering_cost) / ($this->cost_price * $carryingCost));
        
        // Add safety stock buffer
        $eoq += $this->safety_stock;
        
        return (int) round($eoq);
    }

    /**
     * Calculate lead time in days
     */
    public function getTotalLeadTime(): int
    {
        return $this->lead_time_days + $this->supplier_lead_time;
    }

    /**
     * Calculate stock turnover rate
     */
    public function getStockTurnoverRate(): float
    {
        // This would typically be calculated from historical data
        // For now, return a default value
        return $this->demand_forecast > 0 ? $this->demand_forecast / max($this->current_stock, 1) : 0;
    }

    /**
     * Calculate carrying cost
     */
    public function getCarryingCost(): float
    {
        return $this->current_stock * $this->cost_price * ($this->carrying_cost_rate / 100);
    }

    /**
     * Update stock level
     */
    public function updateStock(int $quantity, string $type = 'adjustment', string $notes = null): void
    {
        $oldStock = $this->current_stock;
        
        switch ($type) {
            case 'sale':
                $this->decrement('current_stock', $quantity);
                break;
            case 'purchase':
                $this->increment('current_stock', $quantity);
                break;
            case 'adjustment':
                $this->current_stock += $quantity;
                break;
            case 'return':
                $this->increment('current_stock', $quantity);
                break;
            case 'damage':
                $this->decrement('current_stock', $quantity);
                break;
        }

        $this->save();

        // Log stock change
        activity()
            ->causedBy(auth()->user())
            ->performedOn($this)
            ->log("Stock {$type}: {$oldStock} → {$this->current_stock} ({$notes})");

        // Check if reorder is needed
        if ($this->needsReorder()) {
            $this->triggerReorderNotification();
        }
    }

    /**
     * Trigger reorder notification
     */
    protected function triggerReorderNotification(): void
    {
        // This would typically send notifications to purchasing staff
        // For now, just log the event
        activity()
            ->causedBy(auth()->user())
            ->performedOn($this)
            ->log("Reorder notification triggered for {$this->name} (SKU: {$this->sku})");
    }

    /**
     * Get MRP recommendations
     */
    public function getMRPRecommendations(): array
    {
        if (!$this->is_mrp_enabled) {
            return [];
        }

        $recommendations = [];

        // Stock level recommendations
        if ($this->needsReorder()) {
            $recommendations[] = [
                'type' => 'reorder',
                'priority' => 'high',
                'message' => 'Product needs reordering',
                'quantity' => $this->calculateReorderQuantity(),
                'urgency' => $this->current_stock <= $this->safety_stock ? 'critical' : 'high'
            ];
        }

        // Demand forecasting recommendations
        if ($this->demand_forecast > $this->current_stock) {
            $recommendations[] = [
                'type' => 'demand_forecast',
                'priority' => 'medium',
                'message' => 'Demand forecast exceeds current stock',
                'quantity' => $this->demand_forecast - $this->current_stock,
                'urgency' => 'medium'
            ];
        }

        // Safety stock recommendations
        if ($this->current_stock <= $this->safety_stock) {
            $recommendations[] = [
                'type' => 'safety_stock',
                'priority' => 'critical',
                'message' => 'Stock below safety level',
                'quantity' => $this->safety_stock - $this->current_stock,
                'urgency' => 'critical'
            ];
        }

        return $recommendations;
    }

    /**
     * Scope for active products
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for featured products
     */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    /**
     * Scope for products in stock
     */
    public function scopeInStock(Builder $query): Builder
    {
        return $query->where('current_stock', '>', 0);
    }

    /**
     * Scope for products needing reorder
     */
    public function scopeNeedsReorder(Builder $query): Builder
    {
        return $query->whereRaw('current_stock <= reorder_point');
    }

    /**
     * Scope for MRP enabled products
     */
    public function scopeMRPEnabled(Builder $query): Builder
    {
        return $query->where('is_mrp_enabled', true);
    }

    /**
     * Scope for products by type
     */
    public function scopeByType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    /**
     * Scope for products by category
     */
    public function scopeByCategory(Builder $query, int $categoryId): Builder
    {
        return $query->where('category_id', $categoryId);
    }

    /**
     * Get product dimensions as string
     */
    public function getDimensionsAttribute(): string
    {
        if ($this->dimensions_length && $this->dimensions_width && $this->dimensions_height) {
            return "{$this->dimensions_length} × {$this->dimensions_width} × {$this->dimensions_height}";
        }
        return 'N/A';
    }

    /**
     * Get product volume
     */
    public function getVolumeAttribute(): float
    {
        if ($this->dimensions_length && $this->dimensions_width && $this->dimensions_height) {
            return $this->dimensions_length * $this->dimensions_width * $this->dimensions_height;
        }
        return 0;
    }

    /**
     * Get profit margin
     */
    public function getProfitMarginAttribute(): float
    {
        if ($this->cost_price > 0 && $this->selling_price > 0) {
            return (($this->selling_price - $this->cost_price) / $this->selling_price) * 100;
        }
        return 0;
    }

    /**
     * Get stock value
     */
    public function getStockValueAttribute(): float
    {
        return $this->current_stock * $this->cost_price;
    }
}