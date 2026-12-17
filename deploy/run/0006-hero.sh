#!/bin/bash
# Снимка за началната страница (Unsplash, свободен лиценз): подредена маса с хапки.
cd "$HOME/pirshestvo.bg" || exit 1
curl -sfL "https://images.unsplash.com/photo-1740047602722-b4993b79e4b7?w=1300&q=80&fm=jpg&fit=max" -o storage/app/public/demo/hero.jpg
file storage/app/public/demo/hero.jpg | cut -c1-90
ls storage/app/public/demo | wc -l
