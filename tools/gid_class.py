from dataclasses import dataclass
from datetime import datetime, timezone
from pathlib import Path


@dataclass(frozen=True)  # Python 3.9 compatible (no dataclass(slots=...))
class GID:
    value: int
    steam3_base: int = 1104566400  # 2005-01-01 00:00:00 UTC

    _SEQ_BITS = 20
    _TIME_MASK = 0x3FFFFFFF

    @property
    def time_delta(self) -> int:
        return (self.value >> self._SEQ_BITS) & self._TIME_MASK

    @property
    def unix_timestamp(self) -> int:
        return self.steam3_base + self.time_delta

    @property
    def datetime_utc(self) -> datetime:
        return datetime.fromtimestamp(self.unix_timestamp, tz=timezone.utc)

    def mysql_datetime_utc(self) -> str:
        # MariaDB DATETIME: 'YYYY-MM-DD HH:MM:SS'
        return self.datetime_utc.strftime("%Y-%m-%d %H:%M:%S")