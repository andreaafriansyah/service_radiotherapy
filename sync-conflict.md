# Tutorial Merge/Sync upstream kalo dari fork ada conflict

## kalo site nya belum ada
1. `git remote add <nama-site> <git-site>`
2. `git fetch <nama-site>`
3. `git checkout -b master<nama-site> <nama-site>/master`

## langkah merge
1. `git merge <site-upstream>/master`
2. bereskan seluruh conflict
3. `git add <nama-file-conflict>`
4. `git commit`

## selesai lalu push ke repository
1. `git push <nama-site> master<nama-site>:master`
