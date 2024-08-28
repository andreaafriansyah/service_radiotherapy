# Tutorial Merge/Sync upstream kalo dari fork ada conflict

## kalo site nya belum ada
> git remote add \<nama-site> \<git-site>
  - contoh: git remote add cisalak http://github.com/Terakorp/<...>
> git fetch \<nama-site>
  - contoh: git fetch cisalak
> git checkout -b master\<nama-site> \<nama-site>/master
  - contoh: git checkout -b mastercisalak cisalak/master

## langkah merge
> git merge \<site-upstream>/master
  - contoh: git merge cibi/master
> bereskan seluruh conflict
> git add \<nama-file-conflict>
> git commit

## selesai lalu push ke repository
> git push <nama-site> master\<nama-site>:master
