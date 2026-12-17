<?php
class CommandeControllerV1
{
    public static function lister(): void
    {
        $model = new OrderModel(Flight::db());
        Flight::json($model->lister());
    }

    public static function lire(string $id): void
    {
        $model = new OrderModel(Flight::db());
        Flight::json($model->trouver((int)$id));
    }
}