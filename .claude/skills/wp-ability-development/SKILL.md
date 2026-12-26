---
name: wp-ability-development
description: "Use when designing or reviewing a WordPress ability's inputs, outputs, errors, side effects or permissions."
compatibility: "Targets WordPress 7.0+ (PHP 7.4.0+)."
---

# WordPress Ability Development

Decide what an ability accepts, returns and does. For registration, exposure and client usage, see [wp-abilities-api](../wp-abilities-api/SKILL.md).

## Context to gather

- Who calls the ability, what they want, what they already know (an ID, a slug) and what they need back.
- For an existing ability: its schemas, callbacks, related abilities, docs, tests and known callers. Identify what callers rely on before changing the contract.

## Inputs

- Use the caller's vocabulary in names and descriptions, then map it to WordPress arguments. Explain what each field controls and what omitting it means.
- Ask only for what the caller must supply; look up the rest. For example, take a product ID and quantity, then compute the price.
- Start strict: `additionalProperties: false` on every object with defined fields, including nested ones, plus types, enums and bounds. Broaden later without changing what existing requests mean.
- Group related fields in nested objects, such as `content.raw` and `content.rendered`.
- Prefer one input form per task. For real alternatives, such as ID or slug, use `oneOf` inside that object so mixed or incomplete requests fail.

## Outputs

- Keep one success shape. A collection query returns a collection for zero, one or many matches; avoid a top-level `oneOf`. Check that the intended clients support your schema features.
- Return enough to use directly, including useful values already computed, without costly extras.
- After a write, return the saved state and any side effects the caller needs to know about.
- Require the fields that define success. Use `null` for supporting values that may be unavailable and say what it means. Specify separately when a field may be omitted.

## Errors and empty results

- Return `WP_Error` on failure, with stable, documented codes and data. MCP clients see only the message, so say what went wrong and what to do next.
- No matches is a success with an empty collection. If the underlying read failed, return an error instead: callers may create duplicates after a false "empty".
- If a write fails partway, say what changed and what is unconfirmed. Claim that nothing changed only when you can establish it.
- If the main operation can succeed with incomplete results, define an `errors` array in the output schema, with a stable code, message and optional path per entry. Return it empty on full success.

## CRUD families

- Name abilities `{object}-{action}`: `query` for collections, `get` for one record, plus `create`, `update` and `delete`.
- Register one ability per operation. Don't hide several behind an action parameter.
- Keep shared field names, types and nesting identical across the family.
- Group list filters in one object such as `where`, and say how they combine.
- Make updates partial: require the target, apply only supplied fields, and define how to clear a value. For nested values, state whether they merge or are replaced.

## Annotations

Set all three in `meta.annotations`, considering every path, including hooks, helpers and external services:

- `readonly: true`: execution changes nothing in its environment.
- `destructive: false`: writes are purely additive. Use `true` if any path can overwrite or delete.
- `idempotent: true`: repeating the same call has no additional effect. Sending an email or webhook breaks this; describe irreversible effects explicitly.

`readonly` doesn't mean the ability stays inside the site. Core tracks an `open_world` annotation in [#66799](https://core.trac.wordpress.org/ticket/66799); don't rely on it before it lands.

## Permissions

- Use the permission callback as a preflight, and enforce authorization again during execution, before reading protected data or writing. Share the rules between both.
- For queries, check each matching record and field before returning it.
- REST and MCP can expose error messages, so keep protected data out of them. When existence is sensitive, answer the same for missing and forbidden records.

## Verification

- Test a representative request, invalid input and denied access, and compare the result with the schema.
- Queries: zero, one and several matches. Partial updates: change one field, then check stored values, omission and clearing.
- For abilities exposed over MCP, check `tools/list` and real tool calls with [wp-abilities-verify](../wp-abilities-verify/SKILL.md). A direct PHP call doesn't verify the MCP tool.
- For a published ability, run calls that rely on the existing contract. In a review, tie each finding to a caller-visible consequence and a concrete fix.

## Failure modes

- A partial update changes other fields: find where defaults are filled in or a nested value is replaced.
- A client rejects a schema WordPress accepts: reproduce it in that client and check its keyword support.

## Escalation

For an incompatible change to a published ability, list the calls that would break and ask for an explicit migration decision.
