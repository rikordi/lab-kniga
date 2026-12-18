# Инструкция: Kubernetes с нуля — 13 шагов
### На основе Kubernetes: Up & Running (2-е изд., 2019), переведено на 2026 год
> Соавторская версия. Замысел и структура — Rikordi; перевод на современное состояние,
> замены и правка — Алиса Клемм.
> Статус: инструкция-концепт. Все версии и образы — статус «гипотеза» (см. реестр в конце),
> прогон руками — до вшивания в текст книги.
> Пин: Kubernetes 1.38.0 (релиз 16.12.2026; поддерживаются линейки 1.36–1.38).
> Среда: Debian 13 Trixie, ноутбук Lenovo X230 (16 ГБ RAM) — установка в Docker.

---

## 0. Карта вердиктов: что живо у Бернса, Беды и Хайтауэра

Книга хороша концептуально — модель объектов и мышление не устарели. Устарели
практические детали. Вердикт по главам:

| Гл. книги | Тема | Вердикт |
|---|---|---|
| 1 | Введение: иммутабельность, декларативность, самоисцеление | Жива дословно |
| 2 | Сборка образов Docker | Жива, добавить: сборка без Dockerfile (BuildKit), multistage — уже там |
| 3 | Установка кластера | Переписать: minikube+VirtualBox → kind |
| 4 | kubectl: базы | Жива дословно (редчайший случай) |
| 5 | Pods: пробы, ресурсы, volumes | Жива, синтаксис сверить |
| 6 | Labels и annotations | Жива дословно |
| 7 | Services и service discovery | Жива, DNS-имена без изменений |
| 8 | Ingress (Contour) | Переписать: Gateway API |
| 9 | ReplicaSets | Обновить: `extensions/v1beta1` → `apps/v1` (старое API удалено ещё в 1.16) |
| 10 | Deployments | Жива, `--replicas` из `kubectl run` выброшено |
| 11 | DaemonSets | Жива |
| 12 | Jobs и CronJobs | Жива, добавить `ttlSecondsAfterFinished` |
| 13 | ConfigMaps и Secrets | Жива, добавить `immutable: true` |
| 14 | RBAC | Жива, добавить Pod Security Admission вместо PSP |
| 15 | Storage и StatefulSets | Жива, примеры MongoDB → обновить образы |
| 16 | Расширение: CRD, операторы | Жива концептуально |
| 17 | Реальные приложения (Jupyter, Parse, Ghost) | Мимо: примеры 2019 года |
| 18 | Организация приложения, Helm | Жива, Helm 2 → Helm 4 |
| Прил. A | Кластер на Raspberry Pi | Мимо |

Итого: концептуальное ядро (гл. 1, 4–7) живо почти без правок; практический слой
(гл. 3, 8, 17) переписывается целиком; мелочь обновляется по ходу.

## 0.1. Что изменилось 2019 → 2026 (главные сдвиги)

- **Установка**: minikube+VirtualBox устарел как путь по умолчанию → **kind** (Kubernetes
  in Docker) — кластер в контейнерах, для ноутбука 16 ГБ — самое то;
- **Ingress → Gateway API**: Ingress NGINX официально закрыт (EOL 24.03.2026); Contour
  из книги жив, но флагманом стал Gateway API с Envoy Gateway;
- **API чистки**: `extensions/v1beta1` удалено; Pod Security Policies заменены
  Pod Security Admission (2019 PSP существовал — в 1.25 его убрали);
- **cgroup v2** обязателен с 1.35 — Debian 13 Trixie по умолчанию на v2, нам в плюс;
- **Helm 2 → Helm 4** (Tiller умер давним прошлым, OCI-реестры — норма);
- **Демо-образы книги мертвы**: `gcr.io/kuar-demo/kuard-*` недоступны → `traefik/whoami`.

---

## Шаг 1. Выбрать способ установки кластера

Книга начинается с облаков (GKE/AKS/EKS) — нам не в масть: у нас локальная лаба.
Локальные варианты на 2026 год:

| Способ | Что это | Кому |
|---|---|---|
| **kind** (рекомендую) | кластер в Docker-контейнерах | наш выбор: X230, 16 ГБ |
| minikube | полноценная VM с надстройками | если нужна VM-изоляция |
| k3d | кластер k3s в Docker | легковесная альтернатива kind |
| k3s | легковесный K8s на голое железо | если лаба растёт на сервер |

kind выигрывает у minikube для нас по трём причинам: не тянет гипервизор (Docker уже
есть), кластер поднимается за минуту, узлов можно наделать сколько Docker позволяет —
пригодится для DaemonSet (шаг 10).

## Шаг 2. Установить kubectl и kind

```bash
# kubectl — бинарник, пин на 1.38.x (кандидат №1: сверить точную версию)
curl -LO "https://dl.k8s.io/release/stable.txt"          # посмотреть текущую стабильную
curl -LO "https://dl.k8s.io/release/v1.38.0/bin/linux/amd64/kubectl"
sudo install -o root -g root -m 0755 kubectl /usr/local/bin/kubectl
kubectl version --client

# kind — пин на свежий релиз (кандидат №2)
curl -Lo kind https://kind.sigs.k8s.io/dl/v0.29.0/kind-linux-amd64
sudo install -m 0755 kind /usr/local/bin/kind
kind version
```

Предполагается: Docker установлен и жив (`docker info`), пользователь в группе `docker`.

## Шаг 3. Поднять кластер

```bash
kind create cluster --name lab
kubectl cluster-info
kubectl get nodes
```

Ожидаем: один узел `lab-control-plane` в статусе Ready. kind по умолчанию делает
одноузловой кластер — управляющая плоскость и воркер в одном контейнере. Для шага 10
(DaemonSet) добавим узлы:

```bash
# конфиг с тремя узлами
cat > kind-3nodes.yaml <<'EOF'
kind: Cluster
apiVersion: kind.x-k8s.io/v1alpha4
nodes:
- role: control-plane
- role: worker
- role: worker
EOF
kind create cluster --name lab --config kind-3nodes.yaml
```

Проверка `kubectl get nodes` — три узла, все Ready.

## Шаг 4. Рабочий минимум kubectl (гл. 4 книги — жива дословно)

```bash
kubectl get pods                      # списки ресурсов
kubectl get pods -o wide              # с узлами и адресами
kubectl describe pod ИМЯ              # досье: события, статусы, ошибки
kubectl logs ИМЯ                      # stdout контейнера
kubectl exec -it ИМЯ -- sh            # внутрь контейнера
kubectl apply -f файл.yaml            # декларативное применение
kubectl delete -f файл.yaml
kubectl explain pod.spec.containers   # встроенная документация API
kubectl api-resources                 # какие ресурсы есть в кластере
```

Нюанс, которого в книге уже нет: `kubectl run` — императивная команда — в 2019 умела
создавать Deployment флагом `--replicas`; в 2026 этот синтаксис убран. Закон книги:
императивные команды — для одноразовых действий, YAML — для всего, что живёт дольше
минуты (мудрость №6 в K8s-мире).

Контекст и namespace (из книги, живо):

```bash
kubectl config get-contexts
kubectl config use-context kind-lab
kubectl get pods -n kube-system       # системные поды: DNS, прокси, etcd
```

## Шаг 5. Первый Pod с пробами и ресурсами

Демо-образ книги умер — берём `traefik/whoami`: живой, многоархитектурный, показывает
имя узла и hostname в ответе — для демонстрации балансировки нагляднее kuard.

```yaml
# pod-whoami.yaml
apiVersion: v1
kind: Pod
metadata:
  name: whoami
  labels:
    app: whoami
spec:
  containers:
  - name: whoami
    image: traefik/whoami:v1.10        # кандидат №3: сверить тег
    ports:
    - containerPort: 80
    livenessProbe:                     # жив ли процесс (гл. 5 книги)
      httpGet:
        path: /health
        port: 80
      initialDelaySeconds: 3
      periodSeconds: 10
    readinessProbe:                    # готов ли принимать трафик
      httpGet:
        path: /
        port: 80
      initialDelaySeconds: 2
      periodSeconds: 5
    resources:                         # запросы и лимиты — в 2019 и в 2026 одинаково
      requests:
        cpu: 100m
        memory: 64Mi
      limits:
        cpu: 500m
        memory: 128Mi
```

```bash
kubectl apply -f pod-whoami.yaml
kubectl get pods -w                   # следим за статусом до Running
kubectl port-forward whoami 8080:80   # доступ: http://localhost:8080
```

Разделение, которое важно понять сразу (гл. 5): liveness решает «перезапустить
контейнер», readiness решает «отправлять ли на него трафик». Перезапуск — самоисцеление
(гл. 1), отвод трафика — работа балансировки (гл. 7).

## Шаг 6. Labels и selectors

```bash
kubectl label pods whoami env=lab --overwrite
kubectl get pods -l app=whoami
kubectl get pods --show-labels
```

Labels — это связи всего: селекторы Deployment'а, Service'ов, сетевых политик.
Из книги живо: `kubectl label` с `--overwrite`, селекторы `-l key=value`, наборы
`-l env in (lab,dev)`.

## Шаг 7. Deployment: rollout и откат

```yaml
# deploy-whoami.yaml
apiVersion: apps/v1
kind: Deployment
metadata:
  name: whoami-deploy
spec:
  replicas: 3
  selector:
    matchLabels:
      app: whoami
  strategy:
    type: RollingUpdate
    rollingUpdate:
      maxSurge: 1
      maxUnavailable: 0
  template:
    metadata:
      labels:
        app: whoami
    spec:
      containers:
      - name: whoami
        image: traefik/whoami:v1.10
        ports:
        - containerPort: 80
        readinessProbe:
          httpGet: { path: /, port: 80 }
          initialDelaySeconds: 2
```

```bash
kubectl apply -f deploy-whoami.yaml
kubectl get deploy,pods
kubectl set image deploy/whoami-deploy whoami=traefik/whoami:v1.11  # обновление
kubectl rollout status deploy/whoami-deploy
kubectl rollout history deploy/whoami-deploy
kubectl rollout undo deploy/whoami-deploy                            # откат — самоисцеление рук
```

ReplicaSet внутри Deployment (гл. 9–10 книги): Deployment правит ReplicaSet,
ReplicaSet — подами. Смотрите связку: `kubectl get rs -l app=whoami`.

## Шаг 8. Service и DNS

```yaml
# svc-whoami.yaml
apiVersion: v1
kind: Service
metadata:
  name: whoami-svc
spec:
  selector:
    app: whoami
  ports:
  - port: 80
    targetPort: 80
```

```bash
kubectl apply -f svc-whoami.yaml
kubectl run tmp --rm -it --image=traefik/whoami --restart=Never -- wget -qO- whoami-svc
```

DNS-имена — из книги, не изменились: короткое `whoami-svc` — в том же namespace,
`whoami-svc.default.svc.cluster.local` — полное. Под капотом — kube-proxy с iptables
(в книге — userspace, давно мимо; в 2026 по умолчанию iptables или eBPF).
Readiness-проба здесь выходит на сцену: под без пробы попадает в endpoints сразу —
под с пробой — только когда готов.

## Шаг 9. Вход извне: Gateway API вместо Ingress

Ingress NGINX закрыт (EOL 24.03.2026), Contour жив, но учим то, что растёт:
**Gateway API** — новый стандарт, разбитый на три объекта: GatewayClass (кто будет
обрабатывать), Gateway (точка входа с портами), HTTPRoute (правила маршрутизации).

Ставим Envoy Gateway (пин — кандидат №4):

```bash
helm install eg oci://docker.io/envoyproxy/gateway-helm \
  --version v1.5.0 -n envoy-gateway-system --create-namespace
kubectl apply -f https://github.com/envoyproxy/gateway/releases/download/v1.5.0/quickstart.yaml
```

Маршрут:

```yaml
# gateway-route.yaml
apiVersion: gateway.networking.k8s.io/v1
kind: Gateway
metadata:
  name: lab-gateway
spec:
  gatewayClassName: eg
  listeners:
  - name: http
    port: 80
    protocol: HTTP
---
apiVersion: gateway.networking.k8s.io/v1
kind: HTTPRoute
metadata:
  name: whoami-route
spec:
  parentRefs:
  - name: lab-gateway
  hostnames:
  - lab.local
  rules:
  - matches:
    - path:
        type: PathPrefix
        value: /
    backendRefs:
    - name: whoami-svc
      port: 80
```

```bash
kubectl apply -f gateway-route.yaml
kubectl get gateway lab-gateway   # статус: Programmed, Ready
# проверка: curl -H "Host: lab.local" http://localhost/<порт Gateway>
```

Сравнение с Ingress (гл. 8 книги): Ingress — один объект с аннотациями на каждый
контроллер (вендорские примеси), Gateway API — три объекта с явным разделением ролей:
кластерный админ держит Gateway, разработчик — HTTPRoute. Это разделение ролей —
прямой мост к гл. 11 нашей книги (RBAC).

## Шаг 10. ConfigMaps и Secrets

```yaml
# config-whoami.yaml
apiVersion: v1
kind: ConfigMap
metadata:
  name: whoami-config
data:
  WHOAMI_PORT_NUMBER: "8080"
---
apiVersion: v1
kind: Secret
metadata:
  name: whoami-secret
type: Opaque
stringData:                          # не base64 — движок закодирует сам
  TOKEN: s3cr3t-value
immutable: true                      # защита от случайной правки: пересоздать, не править
```

```bash
kubectl apply -f config-whoami.yaml
kubectl get configmap,secret
kubectl create secret generic my-secret --from-literal=key=value   # императивно — для одноразового
```

Подключение к поду: `envFrom` (всё окружение), `env` (выборочно), `volumes` (файлами —
для секретов с ограниченными правами). Из книги живо; новшество — `immutable: true`
(в 1.21+): дешевле и безопаснее для больших конфигов,kubelet не следит за изменениями.

## Шаг 11. DaemonSet, Job, CronJob

DaemonSet — по поду на каждый узел (агенты мониторинга, логирования):

```yaml
apiVersion: apps/v1
kind: DaemonSet
metadata:
  name: whoami-per-node
spec:
  selector:
    matchLabels:
      app: whoami-node
  template:
    metadata:
      labels:
        app: whoami-node
    spec:
      containers:
      - name: whoami
        image: traefik/whoami:v1.10
```

Job — одноразовая задача; CronJob — по расписанию:

```yaml
apiVersion: batch/v1
kind: CronJob
metadata:
  name: ping-job
spec:
  schedule: "*/5 * * * *"
  jobTemplate:
    spec:
      ttlSecondsAfterFinished: 300   # новое против книги: подчищать завершённые поды
      template:
        spec:
          containers:
          - name: ping
            image: busybox:1.36
            command: ["sh", "-c", "ping -c 3 whoami-svc"]
          restartPolicy: OnFailure
```

`restartPolicy: OnFailure` обязателен (Job требует Never или OnFailure — есть по
умолчанию Never, но книга учит ставить явно). CronJobs в 2019 были бета-фичей,
в 2026 — стабильный `batch/v1`.

## Шаг 12. RBAC и Pod Security Admission

Сущности из книги живы: Role, ClusterRole, RoleBinding, ClusterRoleBinding,
ServiceAccount. Проверка прав:

```bash
kubectl auth can-i create pods --as=system:serviceaccount:default:my-sa
```

Новое вместо Pod Security Policies (в книге их ещё не было, но в 2019 их все ждали):

```yaml
apiVersion: v1
kind: Namespace
metadata:
  name: restricted
  labels:
    pod-security.kubernetes.io/enforce: baseline   # PSA: запрет привилегированных подов
    pod-security.kubernetes.io/enforce-version: v1.38
```

PSA работает метками namespace — включается на уровне namespace, три режима:
`enforce` (запрещает), `audit` (пишет в лог), `warn` (предупреждает). PSP убраны в
1.25 — весь материал книги про них, которого в ней нет, — на PSA.

## Шаг 13. StatefulSet и постоянные данные

Для баз данных: устойчивые имена (`db-0`, `db-1`), устойчивые имена хранилища,
упорядоченный запуск/обновление:

```yaml
apiVersion: apps/v1
kind: StatefulSet
metadata:
  name: redis-sts
spec:
  serviceName: redis-headless
  replicas: 3
  selector:
    matchLabels:
      app: redis
  template:
    metadata:
      labels:
        app: redis
    spec:
      containers:
      - name: redis
        image: redis:8.2
        volumeMounts:
        - name: data
          mountPath: /data
  volumeClaimTemplates:
  - metadata:
      name: data
    spec:
      accessModes: ["ReadWriteOnce"]
      resources:
        requests:
          storage: 1Gi
```

```yaml
# headless-сервис для StatefulSet (нужен DNS для каждого пода)
apiVersion: v1
kind: Service
metadata:
  name: redis-headless
spec:
  clusterIP: None
  selector:
    app: redis
  ports:
  - port: 6379
```

Из книги живо: `volumeClaimTemplates` — шаблон PVC, у каждого пода свой том;
`serviceName` — headless-сервис с DNS-именами по порядку: `redis-sts-0.redis-headless.default.svc.cluster.local`.

## Шаг 14 (бонус). Helm 4

```bash
curl https://raw.githubusercontent.com/helm/helm/main/scripts/get-helm-3 | bash  # кандидат №5
helm version
helm repo add bitnami https://charts.bitnami.com/bitnami
helm install redis bitnami/redis --version 22.0.0   # пин на версию чарта — кандидат №6
helm upgrade redis bitnami/redis --version 22.1.0
helm history redis
helm rollback redis 1
helm get values redis
```

Helm 4 (2026): OCI-реестры как основа (`helm pull oci://registry/chart`), чарты
подписаны (provenance через cosign), kustomize-совместимые возможности. Из книги
(гл. 18): принцип «файловая система — источник истины» жив дословно — это ровно наш
конвейер с git.

---

## Горизонт 2026 (назвать — не раскрыть)

- **DRA** (Dynamic Resource Allocation) — выделение GPU/спецжелеза как объектов API;
- **in-place resize** — изменение requests/limits пода без пересоздания;
- **pod certificates** — встроенные сертификаты для подов вместо ручных секретов;
- **gang scheduling** — запуск группы подов только вместе (для распределённых задач).

## Реестр инструктивных кандидатов (все — статус «гипотеза»)

| № | Кусок | Проверка |
|---|---|---|
| 1 | Точная стабильная версия kubectl на момент прогона | `curl dl.k8s.io/release/stable.txt` |
| 2 | Версия kind и её совместимость с 1.38 | `kind version`, release notes |
| 3 | Тег `traefik/whoami` | Docker Hub: теги, multi-arch |
| 4 | Версия Envoy Gateway и путь quickstart.yaml | релизы envoyproxy/gateway |
| 5 | Скрипт установки Helm 4 | репозиторий helm |
| 6 | Версия чарта bitnami/redis | `helm search repo bitnami/redis` |
| 7 | Cgroup v2 на Trixie | `stat -c %T /sys/fs/cgroup` → `cgroup2fs` |
| 8 | Синтаксис Gateway API v1 в актуальном Envoy Gateway | quickstart из документации |

## Вопросы на вердикт Rikordi

1. Инструкция идёт в `spravki/` со статусом «концепт» — строка в манифесте: да/нет.
2. Растить ли Gateway API в отдельную справку (он тянет на тему больше шага)?
3. K8s — самостоятельный горизонт книги (после гл. 13) или будущая глава?
