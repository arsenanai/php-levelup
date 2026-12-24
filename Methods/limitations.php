<?php

declare(strict_types=1);

enum CoffeeSize: string
{
    case LARGE  = 'large';
    case MEDIUM = 'medium';
    case SMALL  = 'small';

    public function getMilliLiters(): int {
        return match($this) {
            self::LARGE  => 700,
            self::MEDIUM => 500,
            self::SMALL  => 300
        };
    }
}

abstract readonly class Beverage {
    abstract public function prepare(): void;

    final public function pour(): void {
        echo "Pouring into a cup\n";
    }
}

readonly class CoffeeOrder extends Beverage {

    public function __construct(
        public string $customerName,
        protected CoffeeSize $size,
        private string $secretRecipeCode,
        public ?string $syrupFlavor = null,
        public bool $isHot = true,
    ) {}

    public static function createStandardOrder(string $name): static {
        return new static($name, CoffeeSize::MEDIUM, 'SECRET_001');
    }

    public function withDIfferentSize(CoffeeSize $newSize): self {
        return new self(
            $this->customerName, 
            $newSize,
            $this->secretRecipeCode,
        );
    }

    public function prepare(): void {
        echo "Preparing a {$this->size->value} coffee for {$this->customerName}...\n";
    }

    private function addSecretIngredient(): void {
        echo "Adding secret ingredient: {$this->secretRecipeCode}...\n";
    } 

    public static function getShopName(): string {
        return "The Daily Grind";
    }

    public function addTip(string|int $tipAmount, mixed $extraRequest = null): void{
        echo "Tip: {$tipAmount}" . (($extraRequest !== null) ? ", applying " .  json_encode($extraRequest) : "") . "\n";
    }

    public function applyDiscount(callable $discountLogic): void {
        $discountLogic($this);
    }

    public function addToppings(string ...$toppings): void {
        echo "Toppings: " . implode(', ', $toppings) . "\n";
    }
}

// ========== Demo ==========

echo CoffeeOrder::getShopName() . "\n";

$order = CoffeeOrder::createStandardOrder('Tasneem');
$order->prepare();
$order->pour();
$order->addToppings('Caramel', 'Whipped Cream', 'Cinnamon');
$order->addTip(5, ['Make it fast', 'Extra napkin']);
$order->addTip("Keep the change");
$order->applyDiscount(function (CoffeeOrder $o) {
    echo "10% off for {$o->customerName}!\n";
});

echo CoffeeSize::LARGE->getMilliLiters() . " ml\n";

$larger = $order->withDifferentSize(CoffeeSize::LARGE);
echo "Upgraded {$larger->customerName} to large.\n";
