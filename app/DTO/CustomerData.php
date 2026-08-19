<?php

namespace App\DTO;

readonly class CustomerData
{
    /**
     * @param string $name Customer full name.
     * @param string $email Customer email.
     * @param string $street Street and building.
     * @param string $city City name.
     * @param string $postal_code Postal code.
     */
    public function __construct(
        public string $name,
        public string $email,
        public string $street,
        public string $city,
        public string $postal_code,
    ) {}

    /**
     * Creates DTO from raw array payload.
     *
     * @param array<string,mixed> $data Raw customer payload.
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['name'] ?? throw new \InvalidArgumentException('Missing customer name'),
            email: $data['email'] ?? throw new \InvalidArgumentException('Missing customer email'),
            street: $data['street'] ?? throw new \InvalidArgumentException('Missing customer street'),
            city: $data['city'] ?? throw new \InvalidArgumentException('Missing customer city'),
            postal_code: (string)($data['postal_code'] ?? throw new \InvalidArgumentException('Missing customer postal_code')),
        );
    }

    /**
     * Exports DTO to plain array.
     *
     * @return array{name:string,email:string,street:string,city:string,postal_code:string}
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'email' => $this->email,
            'street' => $this->street,
            'city' => $this->city,
            'postal_code' => $this->postal_code,
        ];
    }
}