<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

/**
 * UserGroupModel
 *
 * This class provides methods and properties for user group assignments.
 *
 * The public API takes/returns usernames (matching every caller's existing
 * data), resolving internally to the tcneo_users.id foreign key that
 * tcneo_user_group.user_id actually stores - same approach as
 * AbsenceDayModel/AllowanceModel. Methods returning raw rows (getAllforGroup,
 * getAllforGroupPlusGuests, getAllforUser) join back to tcneo_users so
 * callers reading $row['username'] keep working unchanged. `groupid` keeps
 * its name (it already held a real tcneo_groups.id) even though the column
 * is now `group_id`.
 *
 * @author    George Lewe <george@lewe.com>
 * @copyright Copyright (c) 2014-2026 by George Lewe
 * @link      https://www.lewe.com
 *
 * @package   TeamCal Neo
 * @since     3.0.0
 */
class UserGroupModel
{
  public ?int    $id       = null;
  public ?string $username = null;
  public ?string $groupid  = null;
  public ?string $type     = null;

  private PDO    $db;
  private string $table         = '';
  private string $archive_table = '';
  private string $groups_table  = '';
  private string $users_table   = '';

  /** @var array<string, int|null> */
  private array $userIdCache = [];
  /** @var array<int, string> */
  private array $usernameCache = [];

  //---------------------------------------------------------------------------
  /**
   * Constructor.
   *
   * @param PDO|null             $db   Database connection object
   * @param array<string, string>|null $conf Configuration array
   */
  public function __construct(?PDO $db = null, ?array $conf = null) {
    if ($db !== null && $conf !== null) {
      $this->db            = $db;
      $this->table         = $conf['db_table_user_group'];
      $this->archive_table = $conf['db_table_archive_user_group'];
      $this->groups_table  = (isset($conf['db_table_groups'])) ? $conf['db_table_groups'] : 'groups';
      $this->users_table   = $conf['db_table_users'];
    }
    else {
      global $CONF, $dbModel;
      $this->db            = $dbModel->db;
      $this->table         = $CONF['db_table_user_group'];
      $this->archive_table = $CONF['db_table_archive_user_group'];
      $this->groups_table  = (isset($CONF['db_table_groups'])) ? $CONF['db_table_groups'] : 'groups';
      $this->users_table   = $CONF['db_table_users'];
    }
  }

  //---------------------------------------------------------------------------
  /**
   * Resolves a username to its tcneo_users.id, caching the result.
   *
   * @param string $username Username to resolve
   *
   * @return int|null Resolved id, or null if the username is empty/unknown
   */
  private function resolveUserId(string $username): ?int {
    if ($username === '') {
      return null;
    }
    if (array_key_exists($username, $this->userIdCache)) {
      return $this->userIdCache[$username];
    }
    $id = UserLookup::id($this->db, $this->users_table, $username);
    if ($id === null) {
      return null; // do not cache misses - the user may be created later in this request
    }
    return $this->userIdCache[$username] = (int) $id;
  }

  //---------------------------------------------------------------------------
  /**
   * Resolves a tcneo_users.id back to its username, caching the result.
   *
   * @param int $userId User ID to resolve
   *
   * @return string Username, or '' if not found
   */
  private function resolveUsername(int $userId): string {
    if (isset($this->usernameCache[$userId])) {
      return $this->usernameCache[$userId];
    }
    $username = UserLookup::usernameById($this->db, $this->users_table, $userId) ?? false;
    return $this->usernameCache[$userId] = ($username !== false ? (string) $username : '');
  }

  //---------------------------------------------------------------------------
  /**
   * Archives all user_group records for a given user.
   *
   * @param string $username Username to archive
   *
   * @return bool Query result
   */
  public function archive(string $username): bool {
    $userId = $this->resolveUserId($username);
    $query  = $this->db->prepare('INSERT INTO ' . $this->archive_table . ' SELECT t.* FROM ' . $this->table . ' t WHERE user_id = :user_id');
    $query->bindValue(':user_id', $userId, PDO::PARAM_INT);
    return $query->execute();
  }

  //---------------------------------------------------------------------------
  /**
   * Counts all members of a given group.
   *
   * @param string $groupid Group ID to search by
   *
   * @return int Record count
   */
  public function countMembers(string $groupid): int {
    $query = $this->db->prepare("SELECT COUNT(*) FROM {$this->table} WHERE group_id = :groupid AND (type = :type1 OR type = :type2)");
    $type1 = 'manager';
    $type2 = 'member';
    $query->bindParam(':groupid', $groupid);
    $query->bindParam(':type1', $type1);
    $query->bindParam(':type2', $type2);
    $result = $query->execute();
    return $result ? (int) $query->fetchColumn() : 0;
  }

  //---------------------------------------------------------------------------
  /**
   * Creates a new user-group record.
   *
   * @param string $username Username
   * @param string $groupid  Group ID
   * @param string $type     Type of membership (member, manager)
   *
   * @return bool Query result or false
   */
  public function createUserGroupEntry(string $username, string $groupid, string $type): bool {
    $userId = $this->resolveUserId($username);
    // Prevent duplicate entry
    $query = $this->db->prepare('SELECT COUNT(*) FROM ' . $this->table . ' WHERE user_id = :user_id AND group_id = :groupid');
    $query->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $query->bindParam(':groupid', $groupid);
    $query->execute();
    if ($query->fetchColumn() > 0) {
      return false;
    }
    $query2 = $this->db->prepare('INSERT INTO ' . $this->table . ' (user_id, group_id, type) VALUES (:user_id, :groupid, :type)');
    $query2->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $query2->bindParam(':groupid', $groupid);
    $query2->bindParam(':type', $type);
    return $query2->execute();
  }

  //---------------------------------------------------------------------------
  /**
   * Deletes all records.
   *
   * @param bool $archive Whether to search in archive table
   *
   * @return bool Query result
   */
  public function deleteAll(bool $archive = false): bool {
    $table  = $archive ? $this->archive_table : $this->table;
    $query  = $this->db->prepare('SELECT COUNT(*) FROM ' . $table);
    $result = $query->execute();
    if ($result && $query->fetchColumn()) {
      $query = $this->db->prepare('TRUNCATE TABLE ' . $table);
      return $query->execute();
    }
    return false;
  }

  //---------------------------------------------------------------------------
  /**
   * Deletes all records for a given group.
   *
   * @param string $groupid Group ID to delete
   * @param bool   $archive Whether to use archive table
   *
   * @return bool Query result
   */
  public function deleteByGroup(string $groupid, bool $archive = false): bool {
    $table = $archive ? $this->archive_table : $this->table;
    $query = $this->db->prepare('DELETE FROM ' . $table . ' WHERE group_id = :groupid');
    $query->bindParam(':groupid', $groupid);
    return $query->execute();
  }

  //---------------------------------------------------------------------------
  /**
   * Deletes a user-group record by ID from local class variable.
   *
   * @return bool Query result
   */
  public function deleteById(): bool {
    $query = $this->db->prepare('DELETE FROM ' . $this->table . ' WHERE id = :id');
    $query->bindParam(':id', $this->id);
    return $query->execute();
  }

  //---------------------------------------------------------------------------
  /**
   * Deletes all records for a given user.
   *
   * @param string $username Username to delete
   * @param bool   $archive  Whether to use the archive table
   *
   * @return bool Query result
   */
  public function deleteByUser(string $username = '', bool $archive = false): bool {
    $table  = $archive ? $this->archive_table : $this->table;
    $userId = $this->resolveUserId($username);
    $query  = $this->db->prepare('DELETE FROM ' . $table . ' WHERE user_id = :user_id');
    $query->bindValue(':user_id', $userId, PDO::PARAM_INT);
    return $query->execute();
  }

  //---------------------------------------------------------------------------
  /**
   * Deletes all guests of a group.
   *
   * @param string $groupid Group ID
   * @param bool   $archive Whether to use the archive table
   *
   * @return bool Query result
   */
  public function deleteAllGuests(string $groupid = '', bool $archive = false): bool {
    $table = $archive ? $this->archive_table : $this->table;
    $query = $this->db->prepare("DELETE FROM " . $table . " WHERE group_id = :groupid AND type = 'guest'");
    $query->bindParam(':groupid', $groupid);
    return $query->execute();
  }

  //---------------------------------------------------------------------------
  /**
   * Deletes all managers of a group.
   *
   * @param string $groupid Group ID
   * @param bool   $archive Whether to use the archive table
   *
   * @return bool Query result
   */
  public function deleteAllManagers(string $groupid = '', bool $archive = false): bool {
    $table = $archive ? $this->archive_table : $this->table;
    $query = $this->db->prepare("DELETE FROM " . $table . " WHERE group_id = :groupid AND type = 'manager'");
    $query->bindParam(':groupid', $groupid);
    return $query->execute();
  }

  //---------------------------------------------------------------------------
  /**
   * Deletes all members of a group.
   *
   * @param string $groupid Group ID
   * @param bool   $archive Whether to use the archive table
   *
   * @return bool Query result
   */
  public function deleteAllMembers(string $groupid = '', bool $archive = false): bool {
    $table = $archive ? $this->archive_table : $this->table;
    $query = $this->db->prepare("DELETE FROM " . $table . " WHERE group_id = :groupid AND type = 'member'");
    $query->bindParam(':groupid', $groupid);
    return $query->execute();
  }

  //---------------------------------------------------------------------------
  /**
   * Checks whether a record exists.
   *
   * @param string $username Username to find
   * @param bool   $archive  Whether to use the archive table
   *
   * @return bool True if found, false if not
   */
  public function exists(string $username = '', bool $archive = false): bool {
    $table  = $archive ? $this->archive_table : $this->table;
    $userId = $this->resolveUserId($username);
    $query  = $this->db->prepare('SELECT COUNT(*) FROM ' . $table . ' WHERE user_id = :user_id');
    $query->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $result = $query->execute();
    return (bool) ($result && $query->fetchColumn() > 0);
  }

  //---------------------------------------------------------------------------
  /**
   * @param string $groupid Group ID to search by
   * @param string $sort    Sort order (ASC or DESC)
   *
   * @return array<int, array<string, mixed>> Array with all group records (each row includes a 'username' key)
   */
  public function getAllforGroup(string $groupid, string $sort = 'ASC'): array {
    $records = [];
    $sort    = strtoupper($sort) === 'DESC' ? 'DESC' : 'ASC';
    $query   = $this->db->prepare(
      "SELECT ug.*, ug.group_id AS groupid, u.username AS username FROM {$this->table} ug JOIN {$this->users_table} u ON u.id = ug.user_id WHERE ug.group_id = :groupid AND (ug.type = 'manager' OR ug.type = 'member') ORDER BY u.username $sort"
    );
    $query->bindParam(':groupid', $groupid);
    $result = $query->execute();
    if ($result) {
      while ($row = $query->fetch()) {
        $records[] = $row;
      }
    }
    return $records;
  }

  //---------------------------------------------------------------------------
  /**
   * Gets all manager usernames of a given group ID.
   *
   * @param string $groupid Group ID to search by
   *
   * @return string[] Array with all group records
   */
  public function getAllManagerUsernames(string $groupid): array {
    $records = [];
    $query   = $this->db->prepare(
      "SELECT u.username FROM {$this->table} ug JOIN {$this->users_table} u ON u.id = ug.user_id WHERE ug.group_id = :groupid AND ug.type ='manager' ORDER BY u.username ASC"
    );
    $query->bindParam(':groupid', $groupid);
    $result = $query->execute();
    if ($result) {
      while ($row = $query->fetch()) {
        $records[] = (string) $row['username'];
      }
    }
    return $records;
  }

  //---------------------------------------------------------------------------
  /**
   * Gets all member usernames of a given group ID.
   *
   * @param string $groupid Group ID to search by
   *
   * @return string[] Array with all group records
   */
  public function getAllMemberUsernames(string $groupid): array {
    $records = [];
    $query   = $this->db->prepare(
      "SELECT u.username FROM {$this->table} ug JOIN {$this->users_table} u ON u.id = ug.user_id WHERE ug.group_id = :groupid AND ug.type ='member' ORDER BY u.username ASC"
    );
    $query->bindParam(':groupid', $groupid);
    $result = $query->execute();
    if ($result) {
      while ($row = $query->fetch()) {
        $records[] = (string) $row['username'];
      }
    }
    return $records;
  }

  //---------------------------------------------------------------------------
  /**
   * Gets all groups managed by a given user.
   *
   * @param string $username Username
   *
   * @return array<int, array<string, mixed>> Array with all group records
   */
  public function getAllManagedGroupsForUser(string $username): array {
    $records = [];
    $userId  = $this->resolveUserId($username);
    $query   = $this->db->prepare(
      'SELECT g.* FROM ' . $this->groups_table . ' g JOIN ' . $this->table . ' ug ON g.id = ug.group_id WHERE ug.user_id = :user_id'
    );
    $query->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $result = $query->execute();
    if ($result) {
      while ($row = $query->fetch()) {
        $records[] = $row;
      }
    }
    return $records;
  }

  //---------------------------------------------------------------------------
  /**
   * Gets all usernames of a given group (managers and members and guests).
   *
   * @param string $groupid Group ID to search by
   * @param string $sort    Sort order
   *
   * @return array<int, array<string, mixed>> Array with all group records (each row includes a 'username' key)
   */
  public function getAllforGroupPlusGuests(string $groupid, string $sort = 'ASC'): array {
    $records = [];
    $sort    = strtoupper($sort) === 'DESC' ? 'DESC' : 'ASC';
    $query   = $this->db->prepare(
      'SELECT ug.*, ug.group_id AS groupid, u.username AS username FROM ' . $this->table . ' ug JOIN ' . $this->users_table . ' u ON u.id = ug.user_id WHERE ug.group_id = :groupid ORDER BY u.username ' . $sort
    );
    $query->bindParam(':groupid', $groupid);
    $result = $query->execute();
    if ($result) {
      while ($row = $query->fetch()) {
        $records[] = $row;
      }
    }
    return $records;
  }

  //---------------------------------------------------------------------------
  /**
   * Gets all records for a given user into an array.
   *
   * @param string $username Username to find
   *
   * @return array<int, array<string, mixed>> Array with all records (each row includes a 'username' key)
   */
  public function getAllforUser(string $username): array {
    $records = [];
    $userId  = $this->resolveUserId($username);
    $query   = $this->db->prepare(
      "SELECT ug.*, ug.group_id AS groupid, u.username AS username FROM {$this->table} ug JOIN {$this->users_table} u ON u.id = ug.user_id WHERE ug.user_id = :user_id AND (ug.type = 'manager' OR ug.type = 'member')"
    );
    $query->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $result = $query->execute();
    if ($result) {
      while ($row = $query->fetch()) {
        $records[] = $row;
      }
    }
    return $records;
  }

  //---------------------------------------------------------------------------
  /**
   * Gets all groups for a given user into an array where the index is the
   * groupid and the value is the membership type.
   *
   * @param string $username Username to find
   *
   * @return array<int, string> Group id => membership type
   */
  public function getAllforUser2(string $username): array {
    $records = [];
    foreach ($this->membershipsOf($username, ['manager', 'member']) as $row) {
      $records[$row['group_id']] = $row['type'];
    }
    return $records;
  }

  //---------------------------------------------------------------------------
  /**
   * Gets a record by ID.
   *
   * @param int $id Record ID to find
   *
   * @return bool Query result
   */
  public function getById(int $id): bool {
    $query = $this->db->prepare('SELECT * FROM ' . $this->table . ' WHERE id = :id');
    $query->bindParam(':id', $id);
    $result = $query->execute();
    if ($result && ($row = $query->fetch())) {
      $this->id       = (int) $row['id'];
      $this->username = $this->resolveUsername((int) $row['user_id']);
      $this->groupid  = (string) $row['group_id'];
      $this->type     = (string) $row['type'];
    }
    return $result;
  }

  //---------------------------------------------------------------------------
  /**
   * Gets the first group a user has an entry for.
   *
   * @param string $username Username to find
   *
   * @return string Group ID of first group found or 'unknown'
   */
  public function getGroupName(string $username): string {
    $rows = $this->membershipsOf($username, ['manager', 'member']);
    return $rows === [] ? 'unknown' : (string) $rows[0]['group_id'];
  }

  //---------------------------------------------------------------------------
  /**
   * Gets all group managers of a given group.
   *
   * @param string $groupid Group ID to check
   *
   * @return string[] Array with usernames of group managers
   */
  public function getGroupManagers(string $groupid): array {
    $records = [];
    $type    = 'manager';
    $query   = $this->db->prepare('SELECT u.username FROM ' . $this->table . ' ug JOIN ' . $this->users_table . ' u ON u.id = ug.user_id WHERE ug.group_id = :groupid AND ug.type = :type');
    $query->bindParam(':groupid', $groupid);
    $query->bindParam(':type', $type);
    $result = $query->execute();
    if ($result) {
      while ($row = $query->fetch()) {
        $records[] = (string) $row['username'];
      }
    }
    return $records;
  }

  //---------------------------------------------------------------------------
  /**
   * Gets all groups where the given user is guest.
   *
   * @param string $username Username to check
   *
   * @return string[] Array with usernames of group managers
   */
  public function getGuestships(string $username): array {
    return array_map(fn(array $row) => (string) $row['group_id'], $this->membershipsOf($username, ['guest']));
  }

  //---------------------------------------------------------------------------
  /**
   * Gets all managed groups of a given user.
   *
   * @param string $username Username to check
   *
   * @return string[] Array with usernames of group managers
   */
  public function getManagerships(string $username): array {
    return array_map(fn(array $row) => (string) $row['group_id'], $this->membershipsOf($username, ['manager']));
  }

  //---------------------------------------------------------------------------
  /**
   * Groups in which the calendar hides a user when "Hide Managers in
   * All-by-Group and Group Display" is on: the groups the user manages but is
   * not a member of. A user who is a member of no group is hidden nowhere, so
   * a pure manager stays visible somewhere.
   *
   * @param string $username Username to check
   *
   * @return string[] Group IDs
   */
  public function getHiddenManagerGroups(string $username): array {
    $memberships = $this->getMemberships($username);
    if ($memberships === []) {
      return [];
    }
    return array_values(array_diff($this->getManagerships($username), $memberships));
  }

  //---------------------------------------------------------------------------
  /**
   * Gets all groups that a given user is member of.
   *
   * @param string $username Username to check
   *
   * @return string[] Array with usernames of group managers
   */
  public function getMemberships(string $username): array {
    return array_map(fn(array $row) => (string) $row['group_id'], $this->membershipsOf($username, ['member']));
  }

  //---------------------------------------------------------------------------
  /**
   * Checks whether a given user is manager of any group.
   *
   * @param string $username Username to check
   *
   * @return bool True if he is, false if not
   */
  public function isGroupManager(string $username): bool {
    return $this->membershipsOf($username, ['manager']) !== [];
  }

  //---------------------------------------------------------------------------
  /**
   * Checks whether a given user is manager of a given group.
   *
   * @param string $username Username to check
   * @param string $groupid  Group ID to check
   *
   * @return bool True if he is, false if not
   */
  public function isGroupManagerOfGroup(string $username, string $groupid): bool {
    return $this->membershipsOf($username, ['manager'], $groupid) !== [];
  }

  //---------------------------------------------------------------------------
  /**
   * Checks whether a given user is manager of another given user.
   *
   * @param string $user1 Username to check whether he is manager of user 2
   * @param string $user2 Username to check whether he is managed by user 1
   *
   * @return bool True if he is, false if not
   */
  public function isGroupManagerOfUser(string $user1, string $user2): bool {
    foreach ($this->membershipsOf($user2) as $row) {
      if ($this->membershipsOf($user1, ['manager'], (string) $row['group_id']) !== []) {
        return true;
      }
    }
    return false;
  }

  //---------------------------------------------------------------------------
  /**
   * Checks whether a given user is member of any group.
   *
   * @param string $username Username to check
   *
   * @return bool True if he is, false if not
   */
  public function isGroupMember(string $username): bool {
    return $this->membershipsOf($username, ['member']) !== [];
  }

  //---------------------------------------------------------------------------
  /**
   * Checks whether a given user is guest of any group.
   *
   * @param string $username Username to check
   *
   * @return bool True if he is, false if not
   */
  public function isGuest(string $username): bool {
    return $this->membershipsOf($username, ['guest']) !== [];
  }

  //---------------------------------------------------------------------------
  /**
   * Checks whether a given user is guest of a given group.
   *
   * @param string $username Username to check
   * @param string $groupid  Group ID to check
   *
   * @return bool True if he is, false if not
   */
  public function isGuestOfGroup(string $username, string $groupid): bool {
    return $this->membershipsOf($username, ['guest'], $groupid) !== [];
  }

  //---------------------------------------------------------------------------
  /**
   * Checks whether a given user is member od a given group.
   *
   * @param string $username Username
   * @param string $groupid  Group ID
   *
   * @return bool True if member, false if not
   */
  public function isMemberOfGroup(string $username, string $groupid): bool {
    return $this->membershipsOf($username, ['member'], $groupid) !== [];
  }

  //---------------------------------------------------------------------------
  /**
   * Checks whether a given user is member od a given group.
   *
   * @param string $username Username
   * @param string $groupid  Group ID
   *
   * @return bool True if member, false if not
   */
  public function isMemberOrManagerOfGroup(string $username, string $groupid): bool {
    return $this->membershipsOf($username, ['manager', 'member'], $groupid) !== [];
  }

  //---------------------------------------------------------------------------
  /**
   * Checks whether a given user is member or guest of a given group.
   *
   * @param string $username Username
   * @param string $groupid  Group ID
   *
   * @return bool True if member, false if not
   */
  public function isMemberOrGuestOfGroup(string $username, string $groupid): bool {
    return $this->membershipsOf($username, null, $groupid) !== [];
  }

  //---------------------------------------------------------------------------
  /**
   * Restores all user_group records for a given user.
   *
   * @param string $username Username to restore
   *
   * @return bool Query result
   */
  public function restore(string $username): bool {
    $userId = $this->resolveUserId($username);
    $query  = $this->db->prepare('INSERT INTO ' . $this->table . ' SELECT a.* FROM ' . $this->archive_table . ' a WHERE user_id = :user_id');
    $query->bindValue(':user_id', $userId, PDO::PARAM_INT);
    return $query->execute();
  }

  //---------------------------------------------------------------------------
  /**
   * Saves/updates a record.
   *
   * @param string $username Username
   * @param string $groupid  Group ID
   * @param string $type     Type of relationship
   *
   * @return bool Query result
   */
  public function save(string $username, string $groupid, string $type): bool {
    $userId = $this->resolveUserId($username);
    $query  = $this->db->prepare("SELECT COUNT(*) FROM {$this->table} WHERE user_id = :user_id AND group_id = :groupid");
    $query->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $query->bindParam(':groupid', $groupid);
    $result = $query->execute();
    if ($result && $query->fetchColumn() > 0) {
      $query2 = $this->db->prepare('UPDATE ' . $this->table . ' SET type = :type WHERE user_id = :user_id AND group_id = :groupid');
      $query2->bindParam(':type', $type);
      $query2->bindValue(':user_id', $userId, PDO::PARAM_INT);
      $query2->bindParam(':groupid', $groupid);
    }
    else {
      $query2 = $this->db->prepare('INSERT INTO ' . $this->table . ' (user_id, group_id, type) VALUES (:user_id, :groupid, :type)');
      $query2->bindValue(':user_id', $userId, PDO::PARAM_INT);
      $query2->bindParam(':groupid', $groupid);
      $query2->bindParam(':type', $type);
    }
    return $query2->execute();
  }

  //---------------------------------------------------------------------------
  /**
   * Checks whether two given users share membership or guestship of at least one group.
   *
   * @param string $user1 First username
   * @param string $user2 Second username
   *
   * @return bool True if they do, false if not
   */
  public function shareGroups(string $user1, string $user2): bool {
    $types = ['manager', 'member', 'guest'];
    foreach ($this->membershipsOf($user1, $types) as $row) {
      if ($this->membershipsOf($user2, $types, (string) $row['group_id']) !== []) {
        return true;
      }
    }
    return false;
  }

  //---------------------------------------------------------------------------
  /**
   * Checks whether two given users share membership or managership of at least one group.
   *
   * @param string $user1 First username
   * @param string $user2 Second username
   *
   * @return bool True if they do, false if not
   */
  public function shareGroupMemberships(string $user1, string $user2): bool {
    $types = ['manager', 'member'];
    foreach ($this->membershipsOf($user1, $types) as $row) {
      if ($this->membershipsOf($user2, $types, (string) $row['group_id']) !== []) {
        return true;
      }
    }
    return false;
  }

  //---------------------------------------------------------------------------
  /**
   * Group memberships of a user, optionally filtered by type and group.
   *
   * All memberships of the user are read with one query (ordered by group id)
   * and, on the application connection, kept in the request cache, which any
   * write clears. The group id is compared as an integer, like MySQL compares
   * a string with the integer column.
   *
   * @param string             $username Username
   * @param array<int, string>|null $types    Membership types to keep, null for all
   * @param string|null        $groupid  Group id to keep, null for all
   *
   * @return list<array{id: int, group_id: int, type: string}>
   */
  private function membershipsOf(string $username, ?array $types = null, ?string $groupid = null): array {
    $userId = $this->resolveUserId($username);
    if ($userId === null) {
      return [];
    }
    $load = function () use ($userId): array {
      $query = $this->db->prepare('SELECT id, group_id, type FROM ' . $this->table . ' WHERE user_id = :user_id ORDER BY group_id');
      $query->bindValue(':user_id', $userId, PDO::PARAM_INT);
      $query->execute();
      $rows = [];
      while ($row = $query->fetch()) {
        $rows[] = ['id' => (int) $row['id'], 'group_id' => (int) $row['group_id'], 'type' => (string) $row['type']];
      }
      return $rows;
    };
    $rows = $this->db instanceof \App\Core\AppPdo ? $this->db->cache->remember('ug:' . $this->table . ':' . $userId, $load) : $load();
    return array_values(array_filter($rows, fn(array $row) => ($types === null || in_array($row['type'], $types, true)) && ($groupid === null || $row['group_id'] === (int) $groupid)));
  }

  //---------------------------------------------------------------------------
  /**
   * Reads the memberships of many users with one query and keeps them in the
   * request cache, so later membership checks for these users need no query.
   * Does nothing on a plain PDO.
   *
   * @param array<int, int> $userIds User ids
   */
  public function preload(array $userIds): void {
    if (!$this->db instanceof \App\Core\AppPdo || $userIds === []) {
      return;
    }
    $cache   = $this->db->cache;
    $missing = array_values(array_filter(
      array_unique(array_map('intval', $userIds)),
      fn(int $id) => !$cache->has('ug:' . $this->table . ':' . $id)
    ));
    foreach (array_chunk($missing, 500) as $chunk) {
      $rows  = array_fill_keys($chunk, []);
      $query = $this->db->prepare('SELECT id, user_id, group_id, type FROM ' . $this->table . ' WHERE user_id IN (' . implode(',', array_fill(0, count($chunk), '?')) . ') ORDER BY user_id, group_id');
      $query->execute($chunk);
      while ($row = $query->fetch()) {
        $rows[(int) $row['user_id']][] = ['id' => (int) $row['id'], 'group_id' => (int) $row['group_id'], 'type' => (string) $row['type']];
      }
      foreach ($rows as $id => $memberships) {
        $cache->set('ug:' . $this->table . ':' . $id, $memberships);
      }
    }
  }

  //---------------------------------------------------------------------------
  /**
   * Updates a user-group record from local class variables.
   *
   * @return bool Query result
   */
  public function update(): bool {
    $userId = $this->resolveUserId((string) $this->username);
    $query  = $this->db->prepare('UPDATE ' . $this->table . ' SET user_id = :user_id, group_id = :groupid, type = :type WHERE id = :id');
    $query->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $query->bindParam(':groupid', $this->groupid);
    $query->bindParam(':type', $this->type);
    $query->bindParam(':id', $this->id);
    return $query->execute();
  }

  //---------------------------------------------------------------------------
  /**
   * Updates a groupname in all records.
   *
   * @param string $groupold Old group ID
   * @param string $groupnew New group ID
   *
   * @return bool Query result
   */
  public function updateGroupname(string $groupold, string $groupnew): bool {
    $query = $this->db->prepare('UPDATE ' . $this->table . ' SET group_id = :groupnew WHERE group_id = :groupold');
    $query->bindParam(':groupnew', $groupnew);
    $query->bindParam(':groupold', $groupold);
    return $query->execute();
  }

  //---------------------------------------------------------------------------
  /**
   * Updates the type of membership.
   *
   * @param string $username Username to update
   * @param string $groupid  Group ID to update
   * @param string $type     New membership type
   *
   * @return bool Query result
   */
  public function updateUserGroupType(string $username, string $groupid, string $type): bool {
    $userId = $this->resolveUserId($username);
    $query  = $this->db->prepare('UPDATE ' . $this->table . ' SET type = :type WHERE user_id = :user_id AND group_id = :groupid');
    $query->bindParam(':type', $type);
    $query->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $query->bindParam(':groupid', $groupid);
    return $query->execute();
  }
}
