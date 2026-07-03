<?php

namespace App\Modules\Shipping\Services\Providers;

class ShippingProviderMapperRegistry
{
    /** @var array<string, ShippingProviderMapperContract> */
    private array $mappers = [];

    public function __construct()
    {
        // Automatically register standard mappers
        $this->register(new BostaProviderMapper());
        $this->register(new GenericProviderMapper());
    }

    public function register(ShippingProviderMapperContract $mapper): void
    {
        $this->mappers[$mapper->key()] = $mapper;
    }

    public function get(?string $key): ShippingProviderMapperContract
    {
        if ($key === null || $key === '') {
            return $this->mappers['generic'];
        }

        $key = strtolower(trim($key));

        return $this->mappers[$key] ?? $this->mappers['generic'];
    }

    /**
     * @return array<string, string>
     */
    public function getListForApi(): array
    {
        $list = [];
        foreach ($this->mappers as $key => $mapper) {
            $list[$key] = $mapper->name();
        }
        return $list;
    }

    /**
     * @return array<int, array{key: string, name: string}>
     */
    public function listForUi(): array
    {
        $list = [];
        foreach ($this->mappers as $key => $mapper) {
            $list[] = [
                'key'  => $key,
                'name' => $mapper->name(),
            ];
        }
        return $list;
    }
}

