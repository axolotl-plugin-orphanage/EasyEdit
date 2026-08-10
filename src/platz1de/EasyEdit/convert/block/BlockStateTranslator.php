<?php

namespace platz1de\EasyEdit\convert\block;

use platz1de\EasyEdit\thread\EditThread;
use platz1de\EasyEdit\utils\BlockParser;
use platz1de\EasyEdit\utils\MixedUtils;
use pocketmine\data\bedrock\block\BlockStateData;
use pocketmine\nbt\tag\Tag;
use UnexpectedValueException;
use function is_string;

abstract class BlockStateTranslator
{
	/**
	 * @var array<string, Tag>
	 */
	private array $defaults = [];
	/**
	 * @var array<string, string[]>
	 */
	private array $values = [];

	/**
	 * @param array<string, mixed> $data
	 */
	public function __construct(array $data)
	{
		if (isset($data["defaults"])) {
			$defaults = $data["defaults"];
			if (!is_array($defaults)) {
				throw new UnexpectedValueException("defaults must be an array");
			}
			foreach (MixedUtils::stringifyKeys($defaults) as $state => $value) {
				$this->defaults[$state] = BlockParser::tagFromMixedValue($value);
			}
		}

		if (isset($data["values"])) {
			$values = $data["values"];
			if (!is_array($values)) {
				throw new UnexpectedValueException("values must be an array");
			}
			foreach (MixedUtils::stringifyKeys($values) as $state => $value) {
				if (!is_array($value)) {
					throw new UnexpectedValueException("values must be an array of arrays");
				}
				$allowed = [];
				foreach ($value as $allowedValue) {
					if (!is_string($allowedValue)) {
						throw new UnexpectedValueException("allowed value must be a string");
					}
					$allowed[] = $allowedValue;
				}
				$this->values[$state] = $allowed;
			}
		}
	}

	abstract public function translate(BlockStateData $state): BlockStateData;

	public function applyDefaults(BlockStateData $state, bool $strict = false): BlockStateData
	{
		$states = $state->getStates();
		if ($this->values !== []) {
			foreach ($states as $stateName => $stateValue) {
				if (isset($this->values[$stateName])) {
					$stateValue = BlockParser::tagToStringValue($stateValue);
					if (in_array($stateValue, $this->values[$stateName], true)) {
						continue;
					}
					if ($strict) {
						throw new UnexpectedValueException("State \"$stateName\" is \"$stateValue\", but should be one of " . implode(", ", $this->values[$stateName]));
					}
					EditThread::getInstance()->debug("State \"$stateName\" is \"$stateValue\", but should be one of " . implode(", ", $this->values[$stateName]));
				} else {
					if ($strict) {
						throw new UnexpectedValueException("Unknown state \"$stateName\", only " . implode(", ", array_keys($this->values)) . " are allowed");
					}
					EditThread::getInstance()->debug("Unknown state \"$stateName\"");
				}
				unset($states[$stateName]);
			}
		} else {
			foreach ($states as $stateName => $stateValue) {
				if (!isset($this->defaults[$stateName])) {
					if ($strict) {
						throw new UnexpectedValueException("Unknown state \"$stateName\" for block " . $state->getName());
					}
					unset($states[$stateName]);
				}
			}
		}
		foreach ($this->defaults as $stateName => $stateValue) {
			if (!isset($states[$stateName])) {
				$states[$stateName] = clone $stateValue;
			}
		}
		return new BlockStateData($state->getName(), $states, $state->getVersion());
	}

	abstract public function removeTileData(BlockStateData $state): BlockStateData;
}