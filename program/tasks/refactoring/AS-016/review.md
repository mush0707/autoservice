# AS-016 — review

## Review 2026-12-12 (reviewer subagent, opus)

Base `faeb94a`, reviewed at `7b097f5`; fixes in `21961bd`. Six findings: five fixed, one kept as is.

### Applied

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| A part that fits only the make's models was deleted whatever its brand, including a named other make's part (a Changan part linked to «BYD Seal» by mistake). That contradicts B-PARTS-13's «never a part of another make lost». | `app/Console/Commands/ForgetMake.php`, `plan()` (`$onlyHere`, `$otherBrand`) | **Fix.** A part with a non-empty brand other than the make now refuses the command and is named in the refusal. A brand-less part that fits only the make's models still goes. Tested. | `21961bd` |
| Only the make and the parts were locked. A link to one of the make's models made between the checks and the delete would be removed silently. | `ForgetMake.php`, `plan()` | **Fix.** The make's `vehicle_models` rows are locked `FOR UPDATE` too. A new link takes a key share on its model, so it waits and then fails on its foreign key. | `21961bd` |
| A brand variant («BYD Auto») or a code in `part_codes` that names the make was neither deleted nor listed. | `ForgetMake.php`, `plan()` (`$named`) | **Fix.** The listed-and-kept parts now match the brand and every code too. Tested. | `21961bd` |
| B-PARTS-12 says a part that «lies anywhere» is never deleted, and B-PARTS-13 deletes parts with stock without saying it is the exception. | `program/design/behaviours.md`, B-PARTS-13 | **Fix.** B-PARTS-13 now names itself as the one exception, by the owner's word only. It also names the new refusal and the wider listing. | `21961bd` |
| The test proved less than it claimed: no damaged-item refusal, no invoice row reached only through its order line, no other-brand fits-only part, and a loose «— 1» match. | `tests/Feature/Warehouse/ForgetMakeTest.php` | **Fix.** Four tests were added (damaged item, invoice through its order line, another brand fitting only the make, a variant brand / code listed and kept). The brand line is matched whole. 11 tests in all. | `21961bd` |

### Kept as is

| Finding | Where (file, symbol) | Verdict / why | Trigger / commit / STOP |
|---|---|---|---|
| The ticket lists damaged items among the rows to delete; the command refuses on them instead. | `ForgetMake.php`, `plan()` (`$damagedLines`) | **Kept as is.** The reviewer judged it right. A damaged item is an invoice's record (`damaged_items.invoice_line_id`, B-PARTS-12), and the invoice row naming the part would block its delete anyway. The deviation is recorded in [decisions.md](decisions.md) and the report. | — |

The new class of finding is one line in [review/README.md](../../../review/README.md) § Check: «A deletion that trusts a
link over a name».
