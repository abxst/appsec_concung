#!/usr/bin/env python3
"""SAST quality gate: parse a Semgrep SARIF report and decide pass/fail.

Policy (see docs/PHASE-2-task1-cicd-sast.md for rationale):
  - SARIF level "error"   -> BLOCK the pipeline (exit 1)
  - SARIF level "warning" -> report only, do not block
  - SARIF level "note"    -> informational

Usage:  python gate.py <report.sarif>
Self-check:  python gate.py --selftest
"""
import json
import sys
from collections import Counter


def load_findings(sarif: dict):
    """Yield (rule_id, level, file) for every result in a SARIF doc."""
    for run in sarif.get("runs", []):
        # rule_id -> default level, from the tool's rule metadata
        rule_level = {}
        driver = run.get("tool", {}).get("driver", {})
        for rule in driver.get("rules", []):
            lvl = rule.get("defaultConfiguration", {}).get("level")
            if lvl:
                rule_level[rule["id"]] = lvl
        for res in run.get("results", []):
            rule_id = res.get("ruleId", "<unknown>")
            # result-level "level" wins; else fall back to the rule default; else warning
            level = res.get("level") or rule_level.get(rule_id, "warning")
            loc = (res.get("locations") or [{}])[0]
            path = (loc.get("physicalLocation", {})
                       .get("artifactLocation", {})
                       .get("uri", "?"))
            yield rule_id, level, path


def evaluate(sarif: dict):
    """Return (exit_code, counts, blocking_findings)."""
    counts = Counter()
    blocking = []
    for rule_id, level, path in load_findings(sarif):
        counts[level] += 1
        if level == "error":
            blocking.append((rule_id, path))
    exit_code = 1 if counts["error"] > 0 else 0
    return exit_code, counts, blocking


def report(sarif: dict) -> int:
    exit_code, counts, blocking = evaluate(sarif)
    print("=== SAST Gate (Semgrep) ===")
    print(f"  error  : {counts['error']}   (blocking)")
    print(f"  warning: {counts['warning']} (non-blocking)")
    print(f"  note   : {counts['note']}")
    if blocking:
        print("\nBlocking findings:")
        for rule_id, path in blocking:
            print(f"  [BLOCK] {rule_id}  @ {path}")
    verdict = "FAIL" if exit_code else "PASS"
    print(f"\nGate verdict: {verdict}")
    return exit_code


def selftest():
    """Runnable check so the parsing logic can't break silently."""
    sample = {"runs": [{
        "tool": {"driver": {"rules": [
            {"id": "err.rule", "defaultConfiguration": {"level": "error"}},
            {"id": "warn.rule", "defaultConfiguration": {"level": "warning"}},
        ]}},
        "results": [
            {"ruleId": "err.rule", "locations": [{"physicalLocation":
                {"artifactLocation": {"uri": "app/x.php"}}}]},
            {"ruleId": "warn.rule", "level": "warning"},
            {"ruleId": "err.rule"},  # inherits error from rule metadata
        ],
    }]}
    code, counts, blocking = evaluate(sample)
    assert counts["error"] == 2, counts
    assert counts["warning"] == 1, counts
    assert code == 1, "two errors must fail the gate"
    # a clean report must pass
    code2, _, _ = evaluate({"runs": [{"tool": {"driver": {}}, "results": []}]})
    assert code2 == 0
    print("selftest OK")


def main():
    if len(sys.argv) == 2 and sys.argv[1] == "--selftest":
        selftest()
        return 0
    if len(sys.argv) != 2:
        print(__doc__)
        return 2
    with open(sys.argv[1], encoding="utf-8") as f:
        sarif = json.load(f)
    return report(sarif)


if __name__ == "__main__":
    sys.exit(main())
