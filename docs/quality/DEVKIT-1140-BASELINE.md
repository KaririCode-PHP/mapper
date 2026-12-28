# DevKit 1.14.0 instruction reference verification

The historical instruction reference is updated under the maintainer's
controlled recalibration authorization (26 December 2026). The PHP
8.4.28 workload, method and 1% tolerance remain unchanged.

Two alternating measurements in the same detached working directory
confirmed the following identical instruction counts on original main
(`1fe3b2db9540421453d50ddc031ebe0e6ed41654`) and candidate
(`5d358291cb9219b0b110c993fb2b8afd6c5d44bd`):

| Lane | Previous reference | Main A/B | Candidate A/B | Historical delta |
| --- | ---: | ---: | ---: | ---: |
| mapper-map/opcache | 107081092 | 108680092 | 108680092 | +1.4933% |
| mapper-map/jit | 86154424 | 86712422 | 86712422 | +0.6477% |

Runtime source, runtime dependency lock and workload were unchanged.
The official DevKit `perf:cachegrind --update-baseline` command was
executed only on the clean detached original main; a separate repeat
confirmed both updated counts with zero delta. The recalibration is not
a performance exception for a changed implementation.
