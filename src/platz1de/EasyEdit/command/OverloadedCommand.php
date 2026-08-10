<?php

namespace platz1de\EasyEdit\command;

use pocketmine\utils\AssumptionFailedError;
use pocketmine\utils\Utils;
use function array_shift;

abstract class OverloadedCommand extends EasyEditCommand
{
	/**
	 * @var array<string, SubCommand>
	 */
	private array $children = [];

	/**
	 * @param string       $name
	 * @param SubCommand[] $subcommands
	 * @param string[]     $permissions
	 * @param string[]     $aliases
	 *
	 * @phpstan-param list<string> $aliases
	 */
	public function __construct(string $name, array $subcommands, private bool $defaultToFirst, array $permissions, array $aliases = [])
	{
		parent::__construct($name, $permissions, $aliases);
		foreach ($subcommands as $cmd) {
			foreach ($cmd->getNames() as $n) {
				$this->children[$n] = $cmd;
			}
		}
	}

	public function getExecutor(array &$args): CommandExecutor
	{
		if (isset($this->children[strtolower($args[0] ?? "")])) {
			$executorName = array_shift($args) ?? throw new AssumptionFailedError("This should have filtered");
			return $this->children[strtolower($executorName)];
		}
		return $this->defaultToFirst ? $this->children[Utils::assumeNotFalse(array_key_first($this->children))] : $this;
	}
}