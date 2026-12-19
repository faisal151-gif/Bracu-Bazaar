<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * F18: short lists that administrators manage: item categories and campus meetup spots.
 * Entries are switched off instead of deleted because old records still use the name.
 */
class Site_list_model extends MY_Model
{
    /** table => longest allowed name. Table names below always come from these keys. */
    public const LISTS = ['categories' => 30, 'meetup_spots' => 120];

    /** Active names; $include keeps a switched-off value selectable on a record that already uses it. */
    public function names(string $list, string $include = ''): array
    {
        $names = [];
        foreach ($this->entries($list) as $entry) {
            if ($entry['is_active'] || $entry['name'] === $include) {
                $names[] = $entry['name'];
            }
        }
        return $names;
    }

    public function entries(string $list): array
    {
        return $this->db->order_by('id')->get($list)->result_array();
    }

    public function find(string $list, int $id): ?array
    {
        return $this->db->get_where($list, ['id' => $id])->row_array();
    }

    /** Returns false when the name already exists. */
    public function add(string $list, string $name): bool
    {
        if ($this->db->get_where($list, ['name' => $name])->row_array() !== null) {
            return false;
        }
        return $this->db->insert($list, ['name' => $name]);
    }

    public function setActive(string $list, int $id, bool $active): void
    {
        $this->db->update($list, ['is_active' => $active ? 1 : 0], ['id' => $id]);
    }
}
