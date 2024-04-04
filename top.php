<?php
passthru('top -b -n 1 -d 0.5 |egrep -v "migration/|watchdog/|ksoftirqd/|kworker/|cpuhp/|scsi_|bioset|getty|jbd2/|ext4|kcompact"');
