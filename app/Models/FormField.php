<?php

namespace App\Models;

use App\Enums\FormFieldType;
use Database\Factories\FormFieldFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property FormFieldType $type
 * @property array<int, string>|null $options
 * @property bool $is_required
 * @property bool $must_be_true
 * @property bool $keep_on_anonymization
 * @property string|null $content
 * @property string|null $name
 * @property int $sort_order
 */
class FormField extends Model
{
    /** @use HasFactory<FormFieldFactory> */
    use HasFactory;

    protected $fillable = [
        'form_id',
        'type',
        'name',
        'options',
        'content',
        'is_required',
        'must_be_true',
        'keep_on_anonymization',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'type' => FormFieldType::class,
            'options' => 'array',
            'is_required' => 'boolean',
            'must_be_true' => 'boolean',
            'keep_on_anonymization' => 'boolean',
        ];
    }

    /** @return BelongsTo<Form, $this> */
    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }
}
