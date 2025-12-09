<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buscador Global - Rusowip</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background-color: #121212; color: white; text-align: center; padding: 50px; }
        h1 { color: #ff0000; font-family: impact, sans-serif; letter-spacing: 2px; }
        p { color: #888; }
        
        .search-box { margin: 30px auto; max-width: 500px; display: flex; gap: 10px; }
        input { flex: 1; padding: 15px; border-radius: 5px; border: none; font-size: 1.1em; outline: none; }
        button { padding: 15px 30px; background-color: #e60000; color: white; border: none; border-radius: 5px; font-weight: bold; cursor: pointer; transition: 0.3s; }
        button:hover { background-color: #ff3333; }

        .results { max-width: 800px; margin: 40px auto; display: grid; gap: 20px; }
        
        .card { background-color: #1e1e1e; padding: 20px; border-radius: 10px; border: 1px solid #333; display: flex; align-items: center; justify-content: space-between; text-align: left; }
        .card img { width: 80px; height: 80px; object-fit: contain; background: white; border-radius: 5px; margin-right: 20px; }
        
        .stock-info { display: flex; gap: 30px; text-align: center; }
        .sucursal { padding: 10px 20px; border-radius: 8px; background-color: #2a2a2a; border: 1px solid #444; }
        .sucursal h4 { margin: 0 0 5px 0; color: #aaa; font-size: 0.8rem; text-transform: uppercase; }
        .sucursal .qty { font-size: 1.4em; font-weight: bold; }
        
        .available { color: #00ff00; } /* Verde */
        .out { color: #ff3333; }       /* Rojo */
    </style>
</head>
<body>

    <h1>BUSCADOR DE STOCK DISTRIBUIDO</h1>
    <p>Consulta la disponibilidad en Rusowip (Mina) y Sucursal Coatzacoalcos</p>

    <form method="GET" class="search-box">
        <input type="text" name="q" placeholder="Ej: Teclado, Mouse..." required value="<?php echo isset($_GET['q']) ? $_GET['q'] : ''; ?>">
        <button type="submit">BUSCAR</button>
    </form>

    <div class="results">
        <?php
        if (isset($_GET['q'])) {
            $busqueda = $_GET['q'];
            
            // --- CONFIGURACIÓN DE CONEXIÓN ---
            $host = "localhost";
            $user = "postgres"; 
            $password = "845"; // <--- Tu contraseña correcta
            $port = "5432";

            try {
                // 1. Conexión a Sucursal MINATITLÁN (Rusowip)
                $db_mina = new PDO("pgsql:host=$host;port=$port;dbname=tienda_rusowip", $user, $password);
                $db_mina->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

                // 2. Conexión a Sucursal COATZACOALCOS
                $db_coatza = new PDO("pgsql:host=$host;port=$port;dbname=tienda_coatza", $user, $password);
                $db_coatza->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

                // Preparamos la misma consulta para ambas bases de datos
                $sql = "SELECT nombre, precio, stock, imagen_url FROM productos WHERE nombre ILIKE :busqueda";
                
                // Ejecutamos en Mina
                $stmt1 = $db_mina->prepare($sql);
                $stmt1->execute([':busqueda' => "%$busqueda%"]);
                $res_mina = $stmt1->fetchAll(PDO::FETCH_ASSOC);

                // Ejecutamos en Coatza
                $stmt2 = $db_coatza->prepare($sql);
                $stmt2->execute([':busqueda' => "%$busqueda%"]);
                $res_coatza = $stmt2->fetchAll(PDO::FETCH_ASSOC);

                // COMBINAMOS RESULTADOS
                $productos = [];

                // A. Procesar datos de Mina
                foreach ($res_mina as $p) {
                    $productos[$p['nombre']] = [
                        'img' => $p['imagen_url'],
                        'precio' => $p['precio'],
                        'stock_mina' => $p['stock'],
                        'stock_coatza' => 0 // Asumimos 0 hasta revisar la otra tienda
                    ];
                }

                // B. Procesar datos de Coatza (y unir si ya existe)
                foreach ($res_coatza as $p) {
                    if (isset($productos[$p['nombre']])) {
                        // Si ya existía, solo actualizamos el stock de Coatza
                        $productos[$p['nombre']]['stock_coatza'] = $p['stock'];
                    } else {
                        // Si es exclusivo de Coatza, lo creamos
                        $productos[$p['nombre']] = [
                            'img' => $p['imagen_url'],
                            'precio' => $p['precio'],
                            'stock_mina' => 0,
                            'stock_coatza' => $p['stock']
                        ];
                    }
                }

                // MOSTRAR RESULTADOS
                if (empty($productos)) {
                    echo "<p>No se encontraron productos con ese nombre.</p>";
                } else {
                    foreach ($productos as $nombre => $datos) {
                        // Ajuste inteligente de imagen
                        $img = $datos['img'];
                        if (!str_starts_with($img, 'img/') && !str_starts_with($img, 'http')) {
                            $img = 'img/' . $img;
                        }

                        // Colores según stock
                        $colorMina = $datos['stock_mina'] > 0 ? 'available' : 'out';
                        $colorCoatza = $datos['stock_coatza'] > 0 ? 'available' : 'out';

                        echo "
                        <div class='card'>
                            <div style='display:flex; align-items:center;'>
                                <img src='$img' onerror=\"this.src='https://via.placeholder.com/80?text=No+Img'\">
                                <div>
                                    <h3 style='margin:0;'>$nombre</h3>
                                    <small>Precio: $$datos[precio]</small>
                                </div>
                            </div>
                            
                            <div class='stock-info'>
                                <div class='sucursal'>
                                    <h4>Minatitlán</h4>
                                    <div class='qty $colorMina'>" . $datos['stock_mina'] . " u.</div>
                                </div>
                                <div class='sucursal'>
                                    <h4>Coatza</h4>
                                    <div class='qty $colorCoatza'>" . $datos['stock_coatza'] . " u.</div>
                                </div>
                            </div>
                        </div>";
                    }
                }

            } catch (PDOException $e) {
                echo "<p style='color:red; background:#330000; padding:10px; border-radius:5px;'>Error de conexión: " . $e->getMessage() . "</p>";
            }
        }
        ?>
    </div>

</body>
</html>