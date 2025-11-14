<?php
require_once '../../database.php';
?>


        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Document</title>
            <link rel="stylesheet" href="style.css">
        </head>
        <body>
            <form id="modal-form">
            <div class="form-group">
                <label for="nom">Nom de l'agence</label>
                <input type="text" id="nom" name="nom" required class="form-control" placeholder="Ex: Agro-Business">
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required class="form-control" placeholder="Adresse email">
            </div>

            <div class="form-group">
                <label for="telephone">Téléphone</label>
                <input type="tel" id="telephone" name="telephone" required class="form-control" placeholder="Numéro de téléphone">
            </div>

            <div class="form-group">
                <label for="adresse">Adresse</label>
                <textarea id="adresse" name="adresse" rows="3" required class="form-control" placeholder="Adresse complète"></textarea>
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="3" class="form-control" placeholder="Description de l'agence (facultatif)"></textarea>
            </div>

            <div class="form-group">
                <label for="jours_ouvrables">Jours ouvrables</label>
                <input type="text" id="jours_ouvrables" name="jours_ouvrables" required class="form-control" placeholder="Ex: Lundi-Vendredi">
            </div>

            <div class="form-group">
                <label for="horaires">Horaires d'ouverture</label>
                <textarea id="horaires" name="horaires" rows="3" required class="form-control" placeholder="Ex: Lundi-Vendredi: 8h-17h, Samedi: 9h-13h"></textarea>
            </div>

           
        </form>
        </body>
        </html>
   
