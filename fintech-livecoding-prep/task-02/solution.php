<?php 

declare(strict_types=1);

namespace FintechLiveCoding\Task02;

class Node {
    /** @var array<string, Node> */
    public array $children = [];
    public ?string $gateway = null;
}

class BINRouter {
    private Node $root;

    public function __construct() {
        $this->root = new Node();
    }

    public function addRoute(string $binPrefix, string $gateway): void {
        $current = $this->root;
        $len = strlen($binPrefix);
        for ($i = 0; $i < $len; $i++) {
            $char = $binPrefix[$i];
            if (!isset($current->children[$char])) {
                $current->children[$char] = new Node();
            }
            $current = $current->children[$char];
        }
        $current->gateway = $gateway;
    }

    public function findAllRoutes(string $pan): array {
        $matches = [];
        $this->searchRecursive($this->root, $pan, 0, $matches);
        return $matches;
    }

    private function searchRecursive(Node $node, string $pan, int $index, array &$matches): void {
        if ($index < strlen($pan)) {
            $digit = $pan[$index];

            // Try literal match first (more specific)
            if (isset($node->children[$digit])) {
                $this->searchRecursive($node->children[$digit], $pan, $index + 1, $matches);
            }

            // Try wildcard match second (less specific)
            if (isset($node->children['*'])) {
                $this->searchRecursive($node->children['*'], $pan, $index + 1, $matches);
            }
        }

        if ($node->gateway !== null) {
            $matches[] = $node->gateway;
        }
    }

    public function route(string $pan): ?string {
        $result = $this->findAllRoutes($pan);
        return $result[0] ?? null;
    }
    
    public function removeRoute(string $binPrefix): void {
        $this->removeRecursive($this->root, $binPrefix, 0);
    }

    private function removeRecursive(Node $current, string $prefix, int $index): bool {
        if ($index === strlen($prefix)) {
            $current->gateway = null;
        } else {
            $char = $prefix[$index];
            if (isset($current->children[$char]) &&
                $this->removeRecursive($current->children[$char], $prefix, $index + 1)) {
                unset($current->children[$char]);
            }
        }
        return $current->gateway === null && empty($current->children);
    }
}