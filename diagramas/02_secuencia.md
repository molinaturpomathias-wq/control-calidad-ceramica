# CU03 · Resolver ronda

```mermaid
sequenceDiagram
    actor U as Cuenta
    participant C as index.php
    participant S as ServicioCaso
    participant R as RepositorioPDO
    participant D as MySQL
    U->>C: POST id, ronda, acción y CSRF
    C->>C: Sesión y token
    C->>S: operar con actor de sesión
    S->>R: buscar lote y autorizar
    R->>D: SELECT por id y permiso por planta
    alt Rol o planta ajenos
        S-->>C: Rechazo
        C-->>U: 403 sin cambios
    else Autorizado
        S->>R: iniciar y releer
        R->>D: BEGIN y SELECT FOR UPDATE
        S->>S: Revalidar permiso, ronda y posiciones
        alt Ronda cerrada, antigua o incompleta
            S->>R: revertir
            R->>D: ROLLBACK
            C-->>U: 409
        else Tres posiciones válidas
            S->>S: Comparar cada peso con sus límites
            S->>R: Decisión, estado y movimiento
            R->>D: UPDATE, UPDATE, INSERT
            alt Error de escritura
                S->>R: revertir
                R->>D: ROLLBACK
                C-->>U: 500 controlado
            else Operación completa
                S->>R: confirmar
                R->>D: COMMIT
                C-->>U: 303 y GET del detalle
            end
        end
    end
```

Sin sesión, el controlador redirige al acceso. Un identificador mal formado devuelve 400. Si el permiso cambia durante la operación, se revierte y se responde 403.
