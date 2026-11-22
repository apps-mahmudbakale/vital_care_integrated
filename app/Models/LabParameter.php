<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LabParameter extends Model
{
    use HasFactory;

    public const DATA_TEXT = 'text';
    public const DATA_LONG_TEXT = 'long_text';
    public const DATA_NUMBER = 'number';
    public const DATA_DECIMAL = 'decimal';
    public const DATA_DATE = 'date';
    public const DATA_DATETIME = 'datetime';

    public const DATA_TYPES = [
        self::DATA_TEXT => 'Text',
        self::DATA_LONG_TEXT => 'Long Text',
        self::DATA_NUMBER => 'Number',
        self::DATA_DECIMAL => 'Decimal',
        self::DATA_DATE => 'Date',
        self::DATA_DATETIME => 'Date & Time',
    ];

    protected $fillable = ['name', 'data_type'];

    protected $attributes = [
        'data_type' => self::DATA_TEXT,
    ];

    public function setDataTypeAttribute(mixed $value): void
    {
        $dataType = is_string($value) ? strtolower(trim($value)) : self::DATA_TEXT;

        $this->attributes['data_type'] = array_key_exists($dataType, self::DATA_TYPES)
            ? $dataType
            : self::DATA_TEXT;
    }

    public function getDataTypeLabelAttribute(): string
    {
        return self::DATA_TYPES[$this->data_type] ?? self::DATA_TYPES[self::DATA_TEXT];
    }

    /** HTML input type used when recording a result for this parameter. */
    public function inputType(): string
    {
        return match ($this->data_type) {
            self::DATA_LONG_TEXT => 'textarea',
            self::DATA_NUMBER, self::DATA_DECIMAL => 'number',
            self::DATA_DATE => 'date',
            self::DATA_DATETIME => 'datetime-local',
            default => 'text',
        };
    }

    /** HTML step attribute for numeric inputs. */
    public function inputStep(): ?string
    {
        return match ($this->data_type) {
            self::DATA_NUMBER => '1',
            self::DATA_DECIMAL => 'any',
            default => null,
        };
    }

    /** Validation applied to submitted result values. */
    public function valueValidationRules(): array
    {
        return match ($this->data_type) {
            self::DATA_NUMBER => ['integer'],
            self::DATA_DECIMAL => ['numeric'],
            self::DATA_DATE => ['date_format:Y-m-d'],
            self::DATA_DATETIME => ['date'],
            default => ['string'],
        };
    }

    public function templateItems()
    {
        return $this->hasMany(LabTemplateItem::class);
    }
}
