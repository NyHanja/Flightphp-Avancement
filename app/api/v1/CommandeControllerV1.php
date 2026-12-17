<?php
class CommandeControllerV1
{
    public static function lister(): void
    {
        $model = new OrderModel(Flight::db());
        Reponse::ok($model->lister());
    }

    public static function lire(string $id): void
    {
        $model = new OrderModel(Flight::db());
        $commande = $model->trouver((int)$id);

        if ($commande === null) {
            Reponse::erreur("Commande introuvable", 404);
        }
        Reponse::ok($commande);
    }
}