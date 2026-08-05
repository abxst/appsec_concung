#!/usr/bin/env bash
# k3s uses containerd, not the Docker daemon, so locally-built Docker images must be
# exported and imported into the k3s node's containerd. Only Docker needed.
# Loads both images by default (vuln + fixed); pass an image ref to load just one.
set -e
CTR="casestudy-k3s"
IMAGES=("${@:-casestudy/shop:vuln casestudy/shop:fixed}")
# split the default string into words
read -r -a IMAGES <<< "${IMAGES[*]}"

for IMG in "${IMAGES[@]}"; do
  echo "Exporting $IMG from Docker -> importing into k3s containerd..."
  docker save "$IMG" -o /tmp/k3s-load.tar
  docker cp /tmp/k3s-load.tar "$CTR:/tmp/k3s-load.tar"
  MSYS_NO_PATHCONV=1 docker exec "$CTR" ctr images import /tmp/k3s-load.tar
  rm -f /tmp/k3s-load.tar
done
echo "Done. Loaded: ${IMAGES[*]}"
