<?php

namespace platz1de\EasyEdit\task\pathfinding;

use SplHeap;

/**
 * @phpstan-extends SplHeap<Node>
 */
class NodeHeap extends SplHeap
{
	/**
	 * @param Node $value1
	 * @param Node $value2
	 * @return int
	 */
	public function compare($value1, $value2): int
	{
		return (int) ($value2->getF() - $value1->getF());
	}
}