<?php
/**
 * @copyright Copyright (C) 2026 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package ticketsystem
 */

/**
 * 1.3: a project dimension for tickets (doc/projects.md). Another extension (a project board, a portal) knows which
 * projects exist and who works in them; ticketsystem asks it through this interface. Resolvers are named in
 * ticketsystem.ini [ProjectSettings] Resolvers[]; ticketsystemProject merges their answers.
 *
 * A project key is lower case: a letter, then letters, digits, '_', '.', ':' or '-', at most 32 characters
 * (ticketsystemProject::cleanKey()).
 */
interface ticketsystemProjectResolver
{
    /**
     * The projects whose tickets a user may use with a function.
     *
     * @param int $userId the user's content object id
     * @param string $function 'read' (see the tickets), 'reply' (post and change them) or 'create' (open new ones)
     * @return string[] project keys
     */
    public function projectKeysFor( $userId, $function );

    /**
     * How the tickets of a project are numbered, or null when the resolver does not know the project.
     *
     * @param string $projectKey
     * @return array|null prefix (e.g. 'EXP'), format (with %prefix and %seq, optionally %year), digits
     */
    public function numberingFor( $projectKey );
}
