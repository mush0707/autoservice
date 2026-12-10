# Versions

There is no version yet: every ticket is Unassigned (`"version": "backlog"` in its ledger) until the owner names one.
The first version is written on the owner's word as `versions/versions.json`, the shape Poxi and Zipup's board read:

```json
{
  "versions": [
    {"id": "v-warehouse", "name": "Պահեստ v1", "order": 1, "scope": "the warehouse: places, parts, stock", "status": "open"}
  ]
}
```

A ticket then names its version in its header's «Type / version» row and its ledger's `version`; a scope decision is
written here, verbatim, with its trennity decision id.
