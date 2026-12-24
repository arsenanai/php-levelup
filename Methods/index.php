<?php

declare(strict_types=1);

class User {
    private array $data = [];

    public function __construct(private string $name) {
        $this->data['name'] = $name;
    }

    public function __get(string $key): mixed {
        return $this->data[$key] ?? null;
    }

    public function __set(string $key, mixed $value): void {
        $this->data[$key] = $value;
    }

    public function __call(string $name, array $args): mixed {
        if (str_starts_with($name, 'get')) {
            $prop = lcfirst(substr($name, 3));
            if (array_key_exists($prop, $this->data))
                return $this->data[$prop];
        }
        return null;
    }

    public function __toString(): string {
        return "User: " . json_encode($this->data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    public function __invoke(): string {
        return "Hello, {$this->data['name']}!";
    }
}

function outPrint(mixed $str): void {
    if($str !== null)
        echo $str . PHP_EOL;
}

$user = new User('Арсен');
outPrint($user->name);            //__get         -> "Alice"
$user->email = 'a@b.com';         //__set
$user->comment = "қазақша мәтін"; //__set
outPrint($user->getName());       //__call        -> "Alice"
outPrint($user->getEmail());
outPrint($user->getComment());
outPrint($user->getElse());
outPrint($user->all());
outPrint($user);                  // __toString   -> "User: Alice"
outPrint($user());                // __invoke     -> "Hello, Alice!"
