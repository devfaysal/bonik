<?php

namespace App\Models;

use App\Support\CustomerPhone;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable(['name', 'phone'])]
class Customer extends Model
{
    use HasFactory, LogsActivity;

    public const WALK_IN = 'Walk-in customer';

    public static function displayName(string $name): string
    {
        return $name === self::WALK_IN ? __(self::WALK_IN) : $name;
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class);
    }

    /** Called in the document or directory transaction. A name alone cannot identify a returning customer. */
    public static function registerContact(string $name, ?string $phone): self
    {
        $name = trim($name);
        if ($name === '' || strcasecmp($name, self::WALK_IN) === 0) {
            throw ValidationException::withMessages(['customer' => __('Enter a customer name to save a profile.')]);
        }

        $contact = ['name' => $name, 'phone' => CustomerPhone::digits($phone)];
        if ($contact['phone'] === null) {
            return self::create($contact);
        }

        $existed = self::where($contact)->lockForUpdate()->exists();
        self::upsert([$contact], ['name', 'phone'], ['phone']);
        $customer = self::where($contact)->lockForUpdate()->firstOrFail();

        if (! $existed) {
            activity('customers')
                ->performedOn($customer)
                ->event('created')
                ->withChanges(['attributes' => ['name' => $customer->name, 'phone' => $customer->phone]])
                ->log('created');
        }

        return $customer;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('customers')
            ->logOnly(['name', 'phone'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
