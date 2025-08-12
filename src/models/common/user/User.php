<?php

namespace koinon\models\common\user;

use koinon\models\common\Language;

readonly class User
{
    public string $fullname;
    public string $email;

    public function __construct(
        public int           $id,
        public string        $username,
        public ?int          $matrikel,
        public ?string       $firstname,
        public ?string       $lastname,
        public ?string       $contact_name,
        public ?string       $contact_mail,
        public ?string       $contact_phone,
        public ?Organization $org,
        public ?Organization $org2,
        public ?string       $last_ip,
        public ?int          $last_active,
        public ?string       $user_session,
        public UserType      $user_type,
        public Language      $lang,
        public bool          $instant_email,
    ) {
        $this->fullname = $contact_name ?: ($firstname . ' ' . $lastname);
        $this->email = $username . '@mytum.de';
    }

    /**
     * fetch data for just a single username
     * @param string $username
     * @return User
     */
    public static function byUsername(string $username): User
    {
        return User::byUsernameBatch($username)[$username];
    }

    /**
     * fetch a batch of users given an array of usernames
     * if you know you need data from lots of users at once, use this
     * you can pass null values as well, they will be filtered out
     * @param string|null ...$usernames the list of usernames for which data should be fetched
     * @return array<string,User> an array mapping usernames to User objects
     */
    public static function byUsernameBatch(?string ...$usernames): array
    {
        global $db;
        $usernames = array_values(array_filter($usernames, fn ($username) => isset($username)));
        if (count($usernames) === 0) {
            return [];
        }
        $query_result = $db->execute_query("SELECT user.*
        FROM user
        WHERE user.username IN (" . query_parameters($usernames) . ")", $usernames);
        $result = [];
        while ($row = $query_result->fetch_assoc()) {
            $user = User::fromRow($row);
            $result[$user->username] = $user;
        }
        return $result;
    }

    /**
     * @param array{
     *     id: int,
     *     username: string,
     *     matrikel: int,
     *     firstname: string,
     *     lastname: string,
     *     contact_name: null|string,
     *     contact_mail: null|string,
     *     contact_phone: null|string,
     *     org: string,
     *     org2: string|null,
     *     last_ip: string|null,
     *     last_active: int|null,
     *     user_session: string|null,
     *     user_type: int,
     *     lang: string|null,
     *     instant_email: bool
     * } $row
     * @return User
     */
    public static function fromRow(array $row): User
    {
        return new User(
            $row['id'],
            $row['username'],
            $row['matrikel'],
            $row['firstname'],
            $row['lastname'],
            $row['contact_name'],
            $row['contact_mail'],
            $row['contact_phone'],
            new Organization($row['org']),
            (isset($row['org2']) ? new Organization($row['org2']) : null),
            $row['last_ip'],
            $row['last_active'],
            $row['user_session'],
            UserType::from_db($row['user_type']), // this value seems to no longer be used.
            Language::from_string($row['lang']) ?? Language::German,
            $row['instant_email']
        );
    }

    public static function byId(int $user_id): User
    {
        return self::byIdBatch($user_id)[$user_id];
    }

    /**
     * fetch a batch of users given an array of user ids used in the Koinon database
     * if you know you need data from lots of users at once, use this
     * you can pass null values as well, they will be filtered out
     * @param int|null ...$user_ids the list of user ids for which data should be fetched
     * @return array<int,User> an array mapping usernames to User objects
     */
    public static function byIdBatch(?int ...$user_ids): array
    {
        global $db;
        $user_ids = array_values(array_filter($user_ids, fn ($user_id) => isset($user_id)));
        if (count($user_ids) === 0) {
            return [];
        }
        $query_result = $db->execute_query("SELECT user.*
        FROM user
        WHERE user.id IN (" . query_parameters($user_ids) . ")", $user_ids);
        $result = [];
        while ($row = $query_result->fetch_assoc()) {
            $user = User::fromRow($row);
            $result[$user->id] = $user;
        }
        return $result;
    }

    public static function totalUsers(): int|false
    {
        global $db;
        $result = $db->query("SELECT COUNT(*) as count FROM user");
        if ($result === false) {
            return false;
        }
        $row = $result->fetch_assoc();
        return (int)$row['count'];
    }
}
