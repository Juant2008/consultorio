<?php 
session_start();
define("NRO_REGISTROS",400);
require_once('coneccion/conexion.php');
$suma=0;
// Si se cerro la sesión por otro lado
$definido=isset($_SESSION['usuario']);
// No está definido la variable
if ($definido==false){

    header("Location:error1.php");
    exit();
         
}
   $sql6="UPDATE tab_clientes  set status='N' WHERE movimiento='no' ; ";
$query = $pdo_conn->query($sql6); 

   $sql6="UPDATE tab_clientes  set cedula=trim(cedula); ";
$query = $pdo_conn->query($sql6); 



   $fechaActual = date('Y-m-d');
if(isset($_GET['id_vendedor'])){

  $id_vendedor=$_GET['id_vendedor'];
  $_SESSION['id_vendedor']=$_GET['id_vendedor'];

  $sql2='SELECT *,zona FROM tab_clientes WHERE (id_vendedor = "'.$id_vendedor.'") AND activo="SI"  ';
    
  $query2 = $pdo_conn -> prepare($sql2); 
  $query2 -> execute(); 
  $results = $query2 -> fetchAll(PDO::FETCH_OBJ); 

  if($query2 -> rowCount() > 0) { 
  
    foreach($results as $result) { 

      $cliente                       = $result -> nombres." ".$result -> apellidos;
      $_SESSION['nombres']           = $result -> nombres;
      $_SESSION['nombre']            = $result -> vendedor; 
      $_SESSION['vendedor']          = $result -> vendedor;     
      $_SESSION['id_vendedor']       = $result -> id_vendedor;
      $_SESSION['direccion']         = $result -> direccion;
      $_SESSION['cedula']            = $result -> cedula;
      $_SESSION['celular']           = $result -> celular;      
      $_SESSION['direcciongooglemap']= $result -> direcciongooglemap;       
      $_SESSION['id_cliente']        = $result -> id_cliente;
      $_SESSION['telefono']          = $result -> telefono;
      $_SESSION['vendedor']          = $result -> vendedor;  
     $_SESSION['zona']          = $result -> zona;  
      $nombre=$result -> vendedor;
$zona= $result -> zona;
$direccion=$_SESSION['direccion'];
$cedula=$_SESSION['direccion'];


      } // foreach($results as $result)

    } // if($query2 -> rowCount() > 0)
    
} // if(isset($_GET['id_cliente'])) 

   ?> 
   <!DOCTYPE html>
<html>
<head>

<meta charset="utf-8">
<title>Clientes Por Visitar</title>

<link rel="stylesheet" href="demo/libs/bundled.css">
<script src="demo/libs/bundled.js"></script>
<script src="js/jquery-latest.js"></script>
<link rel="stylesheet" type="text/css" href="css/jquery-confirm.css"/>
<script type="text/javascript" src="js/jquery-confirm.js"></script>

<link rel="stylesheet" type="text/css" >
<script ></script>
<link rel="stylesheet" href="fonts/style.css">

<link rel="shortcut icon" href="imagen/avatar.png" />

<style type="text/css">
    .img{
  margin:10px auto;
  border-radius:50px;
  border: 10px solid #999;
  padding:20px 5px 5px;  width:200px;
  height: 150px;
  overflow: hidden;



  
  }

    .btn-6{

  
  width: 150px;
  padding: 2px;
  border: 4px;
  margin-bottom: 2px;
  box-sizing: border-box;
  font-size: 1.4rem;
  text-align: center;
  text-decoration: none;
    background-color:lightyellow;
  color: #000;
  } 

  .productodato{

    font-size:19px; 
    text-align:center;
    
  }
    .caja{
  display: flex;
  flex-flow: column wrap;
  justify-content: center;
  align-items: center;
  background: white;
}
    .descripcion{

  text-align:left;   

  }
  .monto{

  text-align:center;   

  }
  .cantidad{

    width:65px;
    text-align:center;

  }
  
  @media screen and (max-width:400px ) {

  .productodato{

    font-size:19px; 
    
  }
     
  }   
    @media print {

  /* Utilizar una regla parecida a ésta: */
  .ocultar-al-imprimir {
    display: none;
  }
}
    
</style>

<script>
function printe(){
  //desaparece el boton
  document.getElementById("menu").style.display='none';
  document.getElementById("volver").style.display='none';
  document.getElementById("Imprimir").style.display='none';
  
  //se imprime la pagina
  window.print();
  //reaparece el boton
  document.getElementById("menu").style.display='inline';
  document.getElementById("volver").style.display='inline';
  document.getElementById("Imprimir").style.display='inline';
  
}
</script>

</head>

<body>
  <table class="table table-bordered table-hover">  
  <thead>
  <tr class='th_color'>
    <tD   align="center" width='0.5%'>Cliente</tD>
        <tD  align="center" class='table-header' width='15%'>Estadistica</tD>
    <tD  align="center" class='table-header' width='0.1%'>Direccion</tD>
       
    <tD align="center"  class='table-header' width='0.1%'>Zona</tD> 
    <tD align="center"  class='table-header' width='0.1%'>Accion</tD> 

  </tr>
  </thead>



      <img src='imagen/imgvenezon1.png' alt='logo SevenCorp' width='200px' height='auto'>
   <p><div> <FONT FACE="verdana" SIZE=2 COLOR="green" align="center"><h3>Reporte Clientes Nuevos Visitados</h3> </div> </FONT>
<center>
    <a id="menu" href="panel.php">Menu</a>

    <a id="volver" href="buscar_vendedores.php">Volver</a>
    <a href="#" id="Imprimir" onclick="printe()">Imprimir</a> 
  </div>
  <div class="row">
    <div class="col-md-12">
<div class="panel-body">

<?php 

 $sql = "SELECT id_zona, zona FROM tab_zonas ORDER BY zona ASC";
$result = $pdo_conn->query($sql);

if ($result->rowCount() > 0) {
    echo "<form method='post' action='clientes_nuevos.php'>";
    echo "<label for='zona'>Selecciona una Zona:</label>";
    echo "<select name='id_zona' id='zona'>";

    while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
        echo "<option value='" . $row["id_zona"] . "'>" . $row["zona"] . "</option>";
    }

    echo "</select>";
    echo "<input type='submit' value='Seleccionar'>";
    echo "</form>";
} else {
    echo "No se encontraron zonas.";
}

 $_SESSION['movimiento']="no";

if (isset($_POST['id_zona'])) {
    $id_zona_seleccionada = $_POST['id_zona'];

    // Obtener el nombre de la zona seleccionada
    $sql = "SELECT zona FROM tab_zonas WHERE id_zona = :id_zona";
    $stmt = $pdo_conn->prepare($sql);
    $stmt->execute([':id_zona' => $id_zona_seleccionada]);
    $row4 = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row4) {
        $_SESSION['zona'] = $row4['zona'];
        echo "Zona seleccionada: " . $_SESSION['zona'];
        // ... (Tu código para mostrar el histórico de compras por zona) ...
    } else {
        echo "Zona no encontrada.";
    }
} else {
    echo "No se ha seleccionado ninguna zona.";
}
  $search_keyword = '';
  if(!empty($_POST['search']['keyword'])) {
    $search_keyword = $_POST['search']['keyword'];
  }

function verfecha($vfecha)
{
$fch=explode("-",$vfecha);
$tfecha=$fch[2]."-".$fch[1]."-".$fch[0];
return $tfecha;
}

  $search_keyword = '';
  if(!empty($_POST['search']['keyword'])) {
    $search_keyword = $_POST['search']['keyword'];
  }
$sql = 'SELECT * FROM  tab_clientes   WHERE zona = "'. $_SESSION['zona'].'"   AND movimiento = "'. $_SESSION['movimiento'].'"   ORDER BY zona,nombres DESC ';
  /* Pagination Code starts */
  $per_page_html = '';
  $page = 1;
  $start=0;
  if(!empty($_POST["page"])) {
    $page = $_POST["page"];
    $start=($page-1) * NRO_REGISTROS;
  }
  $limit=" limit " . $start . "," . NRO_REGISTROS;
  $pagination_statement = $pdo_conn->prepare($sql);
  $pagination_statement->execute();

  $row_count = $pagination_statement->rowCount();
  if(!empty($row_count)){
    $per_page_html .= "<div style='text-align:center;margin:20px 0px;'>";
    $page_count=ceil($row_count/NRO_REGISTROS);
    if($page_count>1) {
      for($i=1;$i<=$page_count;$i++){
        if($i==$page){
          $per_page_html .= '<input type="submit" name="page" value="' . $i . '" class="btn-page current" />';
        } else {
          $per_page_html .= '<input type="submit" name="page" value="' . $i . '" class="btn-page" />';
        }
      }
    }
    $per_page_html .= "</div>";
  }
  
  $query = $sql.$limit;
  $pdo_statement = $pdo_conn->prepare($query);
  $pdo_statement->execute();
  $resultados = $pdo_statement->fetchAll();


?>
<form name='frmSearch' action='' method='post'>
<div style='text-align:right;margin:20px 0px;'>

<!--<input type='text' name='search[keyword]' value="<?php echo $search_keyword; ?>" id='keyword' maxlength='25'>-->

    </td>

    </tr>
    <?php
    ?>

<?php 
    $id=0;

  if(!empty($resultados)) {
    foreach($resultados as $row2) {

$id=$id+1;
       if(!empty($_POST['search']['keyword'])) {
    $search_keyword = $_POST['search']['keyword'];
  }
 


 $sql = 'SELECT *, 
    SUM(IF(a.tipo = "BOMBA"            , precio_total, 0)) AS Bomba,
    SUM(IF(a.tipo = "BUJIA"            , precio_total, 0)) AS Bujia, 
    SUM(IF(a.tipo = "CORREA"           , precio_total, 0)) AS Correa,    
    SUM(IF(a.tipo = "FILTRO"           , precio_total, 0)) AS Filtro,
    SUM(IF(a.tipo = "FILTROGAS"        , precio_total, 0)) AS Filtro_gas,    
    SUM(IF(a.tipo = "POLEA"            , precio_total, 0)) AS Polea, 
    SUM(IF(a.tipo = "ROLINERA"         , precio_total, 0)) AS Rolinera,   
    SUM(IF(a.tipo = "SILICON"          , precio_total, 0)) AS Silicon,      
    SUM(IF(a.tipo = "TAPARADIADOR"     , precio_total, 0)) AS Tapa_radiador,    
    SUM(IF(a.tipo = "BOMBAAGUA"        , precio_total, 0)) AS Bomba_agua,  

    SUM(IF(a.tipo = "CRUCETA"          , precio_total, 0)) AS Cruceta,    
    SUM(IF(a.tipo = "ESTOPERA"         , precio_total, 0)) AS Estopera, 
    SUM(IF(a.tipo = "FILTROAIRE"       , precio_total, 0)) AS Filtroaire,    
    SUM(IF(a.tipo = "LAPIZ"            , precio_total, 0)) AS Lapiz,   
    SUM(IF(a.tipo = "MUNON"            , precio_total, 0)) AS Munon,    
    SUM(IF(a.tipo = "PUENTECARDAN"     , precio_total, 0)) AS Puente_cardan, 
    SUM(IF(a.tipo = "PUNTATRIPOIDE"    , precio_total, 0)) AS Punta_tripoide,   
    SUM(IF(a.tipo = "TERMINAL"         , precio_total, 0)) AS Terminal,  

avg(dias_pago)                                            as dias_pago_cliente,
avg(total_desc)                                            as promedio_compras,
   


count(c.nro_factura) as cant_facturas,
a.id_vendedor,
  MAX(c.fecha_reg) as fecha_reg,
d.redsocial                                           as redsocial,
a.margen                                              as margen,
c.id_vendedor                                         as vendedor,
    SUM(a.precio_total)                               AS total, 
    d.cedula                                          as cedula,
    d.id_cliente                                      as id_cliente,
    sum(a.cantidad)                                   AS ventas_productos,
    c.nombre                                          as nombre, 
    avg(c.dias_pago)                                  as dias_pago_cliente,
    max(c.dias_pago)                                  as dias_pago_cliente_atrasado,    
    a.id_producto, a.cantidad, b.producto, b.id_producto, 
    a.tipo                                            as tipo, 
    b.producto                                        AS producto,
    b.cantidad_existencia                             AS existencia,
    b.tipo                                            as tipo2
    FROM  tab_facturas_reng AS a inner join tab_productos b on a.id_producto = b.id_producto 
                                 inner join tab_clientes as d on a.id_cliente=d.id_cliente
                                 inner join tab_facturas AS c on a.id_factura = c.id_factura where  c.id_cliente = "'.$row2['id_cliente'].'"  AND d.activo="SI" ';

  /* Pagination Code starts */
  $per_page_html = '';
  $page = 1;
  $start=0;
  if(!empty($_POST["page"])) {
    $page = $_POST["page"];
    $start=($page-1) * NRO_REGISTROS;
  }
  $limit=" limit " . $start . "," . NRO_REGISTROS;
  $pagination_statement = $pdo_conn->prepare($sql);

  $pagination_statement->execute();

  $row_count = $pagination_statement->rowCount();

  
  $query = $sql.$limit;
  $pdo_statement = $pdo_conn->prepare($query);

  $pdo_statement->execute();
  $resultados = $pdo_statement->fetchAll();

   // foreach($results as $result)

     // if($query2 -> rowCount() > 0)
           $datetime = new DateTime();
   $fechaActual = date('Y-m-d');
$total_suma=0;
if (!empty($resultados)) {
    $previous_zona = null; // Variable para almacenar la zona anterior
    foreach ($resultados as $row3) {
        if ($previous_zona !== null && $row3['zona'] !== $previous_zona) {
            // Genera el salto de página aquí
            echo "<div style='page-break-before: always;'></div>";
        }


      $valores_fecha_reg = explode('-', $row3['fecha_reg']);
      $fecha_reg=$row3['fecha_reg'];
      $datetime1 = date_create($fecha_reg);
      $datetime2 = date_create($fechaActual);
      $contador = date_diff($datetime1, $datetime2);
      $differenceFormat = '%a';
           $dias_pago= $contador->format($differenceFormat); 
 $dias_pago2=$contador->format($differenceFormat); 
?>
<?php 
$puntaje_compras=0;
$puntaje_pago=0;


     $imagen=$row3['cedula'].'.jpg'     ;
 $foto="<img height=250px "."src='imagen/".$imagen."'>" ;
 ?>
<?php 
if ($row3['dias_pago_cliente']>59 and $row3['dias_pago_cliente'] <> 0 ) {
$puntaje_pago=-200;
}elseif ($row3['dias_pago_cliente']>=50 and $row3['dias_pago_cliente'] <> 0 ){
$puntaje_pago=-100;
}elseif ($row3['dias_pago_cliente']>=45 and $row3['dias_pago_cliente'] <> 0 ){
$puntaje_pago=1;
}elseif ($row3['dias_pago_cliente']>=39 and $row3['dias_pago_cliente'] <> 0 ){
$puntaje_pago=100;
}elseif ($row3['dias_pago_cliente']>=31 and $row3['dias_pago_cliente'] <> 0 ){
$puntaje_pago=200;
}elseif (($row3['dias_pago_cliente']<=30 and $row3['dias_pago_cliente'] <> 0)  or ($row3['dias_pago_cliente']<>0 and $row3['dias_pago_cliente'] <=0)){  
$puntaje_pago=250;  
}else{
$puntaje_pago=0;
 } 

if ($row3['promedio_compras']<=100 and $puntaje_pago <> 0) {
$puntaje_compras=50;
}elseif ($row3['promedio_compras']<=120 and $puntaje_pago > 0){
$puntaje_compras=100;
}elseif ($row3['promedio_compras']<=150 and $puntaje_pago > 0){
$puntaje_compras=100;
}elseif ($row3['promedio_compras']<=200 and $puntaje_pago > 0){  
$puntaje_compras=200;  
}elseif ($row3['promedio_compras']<=250 and $puntaje_pago > 0){
$puntaje_compras=250;
}elseif ($row3['promedio_compras']>=251 and $puntaje_pago > 0){
$puntaje_compras=300;

}
//echo $row3['dias_pago_cliente'];
//echo $puntaje_compras;
//echo $puntaje_pago;

     $imagen=$row2['cedula'].'.jpg'     ;
 $foto="<img height=180px "."src='imagen/".$imagen."'>" ;
?>
<center>
  <tr class='img'>
    <td  class="btn-6"><B> <font size="3px" face="verdana" color="black" align = "center"><?php echo $row2['nombres']; ?></font></B><br><?php echo"Sr(a)"; ?><?php echo" "; ?><?php echo $row2['apellidos']; ?><font size="2px" face="verdana" color="black" align = "center"><br><?php echo $row2['cedula']; ?>
<br><font size="1px" face="verdana" color="blue" align = "center"><?php echo "ACCESO WEB"; ?><br><font size="2px" face="verdana" color="red" align = "center"> <?php echo $row2['usuario']; ?><br><?php echo $row2['clave']; ?>


 <td align="left"><div >
<?php     
      if ($puntaje_pago+$puntaje_compras>=600 and $puntaje_pago  <> 0 and $puntaje_compras <> 0) {?>
</a></button><font size="2px" face="verdana" color="black" align = "center"><b>Credito:<b> <font size="3px" face="verdana" color="blue" align = "center"> <?php        echo "Excepcional"; ?>
<?php }elseif ($puntaje_pago+$puntaje_compras<=200 and $puntaje_pago  <> 0  and $puntaje_compras  <> 0  ) {?>
</a></button><font size="2px" face="verdana" color="black" align = "center"><b>Credito:<b> <font size="3px" face="verdana" color="blue" align = "center"> <?php        echo "Desfavorable"; ?>
<?php }elseif ($puntaje_pago+$puntaje_compras<=300 and $puntaje_pago <> 0   and $puntaje_compras  <> 0) {?>
</a></button><font size="2px" face="verdana" color="black" align = "center"><b>Credito:<b> <font size="3px" face="verdana" color="blue" align = "center"> <?php        echo "Regular"; ?>
<?php }elseif ($puntaje_pago+$puntaje_compras<=449 and $puntaje_pago <> 0   and $puntaje_compras  <> 0) {?>
</a></button><font size="2px" face="verdana" color="black" align = "center"><b>Credito:<b> <font size="3px" face="verdana" color="blue" align = "center"> <?php        echo "Regular"; ?>
<?php }elseif ($puntaje_pago+$puntaje_compras<=500 and $puntaje_pago <> 0  and $puntaje_compras <> 0) {?>
</a></button><font size="2px" face="verdana" color="black" align = "center"><b>Credito:<b> <font size="3px" face="verdana" color="blue" align = "center"> <?php        echo "Bueno"; ?>
<?php }elseif ($puntaje_pago+$puntaje_compras<=600 and $puntaje_pago  <> 0  and $puntaje_compras  <> 0) {?>
</a></button><font size="2px" face="verdana" color="black" align = "center"><b>Credito:<b> <font size="3px" face="verdana" color="blue" align = "center"> <?php        echo "Muy Bueno"; ?>
<?php }elseif ($puntaje_pago+$puntaje_compras < 0 ) {?>
</a></button><font size="2px" face="verdana" color="black" align = "center"><b>Credito:<b> <font size="3px" face="verdana" color="blue" align = "center"> <?php        echo "Muy Desfavorable"; ?>
<?php }else{?>
</a></button><font size="2px" face="verdana" color="black" align = "center"><b>Credito:<b> <font size="3px" face="verdana" color="blue" align = "center"> <?php        echo "Sin Pagos"; ?>
<?php } ?>
<font size="2px" face="verdana" color="black" align = "center"><br>Mayor Retraso: <font size="2px" face="verdana" color="blue" align = "center"><?php echo number_format($row3['dias_pago_cliente_atrasado'],0); ?><?php echo " " ?>Dias
</a></button><font size="2px" face="verdana" color="black" align = "center"><br>Promedio Pago: <font size="2px" face="verdana" color="blue" align = "center"><?php        echo number_format($row3['dias_pago_cliente'],0); ?><?php        echo " " ?>Dias 
</a></button><font size="2px" face="verdana" color="black" align = "center"><br>Promedio Compras: <font size="2px" face="verdana" color="blue" align = "center"><?php        echo number_format($row3['promedio_compras'],0); ?><?php echo " " ?><?php echo "$" ?>


     <br>
</a></button><font size="2px" face="verdana" color="black" align = "center">Activo:<b> <font size="3px" face="verdana" color="blue" align = "center"> <?php  echo $row2['activo'];  ?>

<br>      
<div><font size="2px" face="verdana" color="black" align = "center"><?php echo "Dias sin Reportar Pedidos:"; ?><?php echo " "; ?><font size="3px" face="verdana" color="blue" align = "left"><?php echo $dias_pago2; ?><?php echo " "; ?><?php echo "Dias"; ?> </div>

   <!-- <br><?php echo " Puntaje de Credito"; echo " "; echo $puntaje_compras+$puntaje_pago; ?>
    <br><?php echo " Puntaje Compras"; echo " "; echo $puntaje_compras; ?>
    <br><?php echo " Puntaje Pagos"; echo " "; echo $puntaje_pago; ?>
    <br><?php echo " Promedio dias Pago"; echo " "; echo number_format($row3['dias_pago_cliente'],0);?>-->
<td>

      <font size="2px" face="verdana" color="black" align = "center"><?php echo $row2['direccion']; ?><br> 
              <B> <font size="3px" face="verdana" color="black" align = "center">Telefono: <?php echo $row2['celular']; ?>  
     
           <br>   <B> <font size="2px" face="verdana" color="black" align = "center">Instagram: <?php echo $row2['redsocial']; ?>   
           <br>   <B> <font size="2px" face="verdana" color="black" align = "center">Correo: <?php echo $row2['correo']; ?>      
           <br>   <B> <font size="2px" face="verdana" color="black" align = "center">Googlemap: <?php echo $row2['direcciongooglemap']; ?>     
          <br>   <B> <font size="2px" face="verdana" color="black" align = "center">Id Visita: <?php echo $row2['id_visita']; ?> 
</a></button><font size="2px" face="verdana" color="black" align = "center">
<button class="btn-6">
       


</td>


</div>
  </td>
  <td>
</a></button><font size="4px" face="verdana" color="black" align = "center"><b> <font size="3px" face="verdana" color="black" align = "center"> <?php  echo $row2['zona'];  ?>
<br><br></a></button><font size="4px" face="verdana" color="black" align = "center"><b> <font size="3px" face="verdana" color="black" align = "center"> <?php  echo $row2['vendedor'];  ?>
           <td id="Imprimir">       <div class="ocultar-al-imprimir" id="Imprimir" style="text-align: center; background-color: lightgreen; color: red;">
      <a  href="visita_hecha_cliente.php?

      vendedor=<?php echo $row2['vendedor']; ?>&
      id_vendedor=<?php echo $row2['id_vendedor']; ?>& 
      cedula=<?php echo $row2['cedula']; ?>& 
      direccion=<?php echo $row2['direccion']; ?>& 
      nombres=<?php echo $row2['nombres']; ?>&
      id_cliente=<?php echo $row2['id_cliente'] ;?>&     
      nombre=<?php echo $row2['nombres']; ?>& 
      celular=<?php echo $row2['celular']; ?>& 
      panimport=<?php echo "NO"; ?>&       
      fecha_reg=<?php echo $row2['fecha_reg']; ?>" id="Imprimir"><button class="btn-7">Cliente Visitado</a> 
        <div class="ocultar-al-imprimir" id="Imprimir" style="text-align: center; background-color: lightgreen; color: red;">
      <button class="btn-6">  <a href="https://api.whatsapp.com/send?phone=<?php echo $row2['celular'];?>&text=Saludos%20Cordiales,%20<?php echo $row2['nombres'];?>,%20%20Estimado(a),%20<?php echo $row2 ['apellidos'];?>%20Adjunto%20Le%20Enviamos%20el%20listado%20Vigente%20Muchas%20Gracias%20por%20la%20Atenciòn en su tienda." target="_blank">Envio Lista</a>
           <button class="btn-6">   <a align = "center" href="https://api.whatsapp.com/send?phone=<?php echo $row2['celular'];?>&text=SALUDOS amigos,%20<?php echo $row2['nombres'];?>%20Estimado, <?php echo $row2['apellidos'];?>
%20Quiero destacar el excelente trato que recibi en tu negocio, Recibe
%20un
%20cordial
%20saludo
%20de
%20ONE4CARS
%20estoy
%20muy
%20contento
%20de
%20poder
%20formar
%20parte
%20de
%20tus
%20proveedores,
%20quiero que sepas
%20que
%20somos
%20la
%20fuente
%20principal
%20en
%20el
%20pais
%20como
%20distribuidores
%20exclusivos
%20de
%20la
%20marca
%20ONE4CARS,
%20que
%20distribuye
%20Filtros de Aceite,
%20Filtros de Gasolina,
%20Poleas y Correas,
%20Rodamientos y Pilas de Bomba de Gasolina, ademas
%20en unas semanas esta arribando un container con Bujias, Crucetas, Suspension, Puentes de Cardan, Puntas de Tripoide y Tapas de Radiador
%20entre
%20otros
%20productos,
%20queremos
%20invitarte
%20a
%20accesar
%20a
%20nuestro
%20portal web
%20https://one4cars.com/
%20,
%20e
%20ingresar
%20al
%20Area
%20Comercios
%20con su
%20%20%20LOGIN : <?php echo $row2['usuario'];?>
%20%20%20%20PASSWORD :
%20<?php echo $row2['clave'];?>
%20Alli
%20Podras
%20hacer
%20tus
%20pedidos,
%20encontraras los listados de Precio,
%20tus Facturas Pendientes,
%20Historial de Facturas y estadisticas muy utiles,
%20Te
%20invito a revisar y actualizar tu inventario con nuestros productos,
%20que en cuanto a Garantia, Precio y Calidad, 
%20Tenemos la mejor Oferta,
%20Cualquier
%20comentario acerca de la plataforma sera bien recibido,
%20estamos
%20muy
%20contentos
%20de
%20contar
%20con
%20usted
%20como
%20aliado
%20comercial.
%20un abrazo y Exitos" target="_blank">Contacto Inicial</a><br> 
   <button class="btn-6">   <a align = "center" href="https://api.whatsapp.com/send?phone=<?php echo $row3['celular'];?>&text=SALUDOS amigos,%20<?php echo $row['nombres'];?>%20Estimado, <?php echo $row['apellidos'];?>
%20Recibe
%20un
%20cordial
%20saludo
%20de
%20la
%20gerencia
%20de
%20ventas
%20de
%20ONE4CARS
%20estamos
%20muy
%20contentos
%20de
%20poder
%20formar
%20parte
%20de
%20sus
%20proveedores,
%20Nuestro
%20Representante
%20en
%20la
%20zona
%20lo
%20aprecia
%20mucho
%20como
%20cliente,
%20Nuestro
%20vendedor
%20es
%20<?php echo $row['vendedor'];?>
%20
%20
%20
%20
%20
%20y
%20en
%20reiteradas
%20oportunidades
%20nos
%20ha
%20recomendado
%20que
%20nuestro
%20producto
%20deberia
%20estar
%20siempre
%20en
%20su
%20apreciado
%20negocio,
%20queremos
%20expresarle
%20que
%20somos
%20la
%20fuente
%20principal
%20en
%20el
%20pais
%20como
%20distribuidores
%20exclusivos
%20de
%20la
%20marca
%20ONE4CARS,
%20que
%20distribuye
%20Filtros
%20de
%20Aceite,
%20Filtros
%20de
%20Gasolina,
%20Rodamientos
%20de
%20Rueda,
%20Bujias,
%20correas
%20Micro
%20V, 
%20Tapas
%20de
%20Radiador,
%20Poleas,
%20entre
%20otros
%20productos,
%20queremos
%20invitarlo
%20a
%20accesar
%20a
%20nuestro
%20portal web
%20https://one4cars.com/
%20,
%20e
%20ingresar
%20al
%20Area
%20Comercios
%20con su
%20%20%20LOGIN : <?php echo $usuario;?>
%20%20%20%20PASSWORD :
%20<?php echo $clave;?>
%20Alli
%20Podras
%20hacer
%20tus
%20pedidos,
%20encontraras los listados de Precio,
%20tus Facturas Pendientes,
%20Historial de Facturas y estadisticas muy utiles,
%20Te
%20invito a revisar y actualizar tu inventario con nuestros productos,
%20que en cuanto a Garantia, Precio y Calidad, 
%20Tenemos la mejor Oferta,
%20Cualquier
%20comentario acerca de la plataforma sera bien recibido,
%20estamos
%20muy
%20contentos
%20de
%20contar
%20con
%20usted
%20como
%20aliado
%20comercial.
%20un abrazo y Exitos" >Contacto WEB</a><br>       

 

   <button class="btn-6">   <a align = "center" href="https://api.whatsapp.com/send?phone=<?php echo $row3['celular'];?>&text=SALUDOS amigo%20 <?php echo $row['apellidos'];?>
%20ya
%20ingresó
%20en
%20www.one4cars.com
%20en
%20el
%20área
%20de
%20comercios
%20con
%20su
%20%20%20LOGIN : <?php echo  $usuario;?>
%20y
%20su
%20%20%20%20PASSWORD :
%20<?php echo $clave;?>
%20?
%20Alli
%20puedes
%20hacer
%20tus
%20pedidos
%20y
%20consultar
%20informacion
%20del
%20interés
%20de
%20tu
%20tienda,
%20te
%20invito a revisar y actualizar tu inventario con nuestros productos,
%20O
%20SI
%20prefieres
%20indicanos
%20si te mandamos un excelente Vendedor
%20para que te visite Regularmente
%20de acuerdo a tu Agenda,
%20Recuerda
%20que en cuanto a Garantia, Precio y Calidad, 
%20Tenemos la mejor Oferta,
%20Cualquier
%20comentario acerca de la plataforma será bien recibido,
%20estamos
%20muy
%20contentos
%20de
%20contar
%20con
%20usted
%20como
%20aliado
%20comercial.
%20un abrazo y Exitos" >Recordatorio/WEB</a></button>
   <div style="text-align: center; background-color: lightyellow; color: red;">
      <button class="btn-6"><a href="pedido_productos_web.php?id_cliente=<?php echo $row['id_cliente'];?>&vendedor=<?php echo $row['vendedor'];?>&nombre=<?php echo $row['vendedor'];?>&direccion=<?php echo $row['direccion'];?>&nombres=<?php echo $row['nombres'];?>&id_vendedor=<?php echo $row['id_vendedor'];?>  ">Toma Pedido</a>
           <button class="btn-6">    <a href="cliente_visitado_vendedor_clientes.php?id_cliente=<?php echo $row2['id_cliente'] ?>&usuario=<?php echo $row2['usuario'] ?>&id_vendedor=<?php echo $row2  ['id_vendedor'] ?>&id_cliente=<?php echo $row2  ['id_cliente'] ?>&
nombres=<?php echo $row2['nombres'] ?>& 
vendedor=<?php echo $row2['vendedor'] ?>& 
nombre=<?php echo $row2['vendedor'] ?> ">Visita Vendedor</a>

  <br>
   <button class="btn-6">    <a href="cliente_visitado_oficina_clientes.php?id_cliente=<?php echo $row2['id_cliente'] ?>&usuario=<?php echo $row2['usuario'] ?>&id_vendedor=<?php echo $row2  ['id_vendedor'] ?>&id_cliente=<?php echo $row2  ['id_cliente'] ?>&
nombres=<?php echo $row2['nombres'] ?>& 
vendedor=<?php echo $row2['vendedor'] ?>& 
nombre=<?php echo $row2['vendedor'] ?> ">Visita Oficina</a>

   <button class="btn-6">    <a href="cliente_visitado_por_otro_vendedor.php?id_cliente=<?php echo $row2['id_cliente'] ?>&usuario=<?php echo $row2['usuario'] ?>&id_vendedor=<?php echo $row2  ['id_vendedor'] ?>&id_cliente=<?php echo $row2  ['id_cliente'] ?>&
nombres=<?php echo $row2['nombres'] ?>& 
vendedor=<?php echo $row2['vendedor'] ?>& 
nombre=<?php echo $row2['vendedor'] ?> ">Visita Otro</a>


  </td>


   <td>
     <div class="ocultar-al-imprimir" id="Imprimir" style="text-align: center; background-color: lightgreen; color: red;">
<font size="2px" face="verdana" color="black" align = "center"><div style="text-align: center; background-color: lightyellow; color: red;">
     <button class="btn-6"> <a href="clientes_reporte.php?id_cliente=<?php echo $row['id_cliente']?>">Ficha/Cliente</a></button><br>

<font size="2px" face="verdana" color="black" align = "center"><div style="text-align: center; background-color: lightyellow; color: red;">
   <button class="btn-6">    <a href="clientes_editar.php?id_cliente=<?php echo $row['id_cliente'] ?>&nombres=<?php    echo $row['nombres'] ?>&
    id_vendedor=<?php    echo $row['id_vendedor'] ?>&nombre=<?php    echo $row2['vendedor'] ?>&zona=<?php    echo $row['zona'] ?>&tipo=<?php    echo $row['tipo'] ?>')">Editar Cliente</a>        
<br><div style="text-align: center; background-color: lightyellow; color: red;">
    <br> <button class="btn-6"> <a href="#" onclick="Validar4(<?php echo $row['id_cliente']?>, '<?php echo $row['nombres'] ?>')">Eliminar</a>


<div style="text-align: center; background-attachment: color lightsky;blue ; color: black;">



<font size="2px" face="verdana" color="black" align = "center"><div style="text-align: center; background-color: lightyellow; color: red;">

     <a href="https://api.whatsapp.com/send?phone=<?php echo $row3['celular'];?>&text=Saludos%20Cordiales,%20<?php echo $row['nombres'];?>%20Adjunto%20Le%20Enviamos%20el%20listado%20Vigente%20Muchas%20Gracias%20por%20su%20Atenciòn." > <button class="btn-6">Contacto</a><br>

<font size="2px" face="verdana" color="black" align = "center"><div style="text-align: center; background-color: lightyellow; color: red;">

      <a href="https://api.whatsapp.com/send?phone=<?php echo $row3['celular'];?>&text=SALUDOS,%20<?php echo $row['apellidos'];?>
%20Recibe
%20un
%20cordial
%20saludo
%20de
%20la
%20gerencia
%20de
%20ventas
%20de
%20ONE4CARS
%20estamos
%20muy
%20contentos
%20de
%20poder
%20formar
%20parte
%20de
%20sus
%20proveedores,
%20queremos
%20conocer
%20como
%20ha
%20sido
%20el
%20feedback
%20con
%20sus
%20apreciados
%20clientes
%20y
%20nuestros
%20productos,
%20le
%20agradecemos
%20de
%20antemano
%20la
%20gentileza
%20de
%20sus
%20comentarios,
%20estamos
%20muy
%20contentos
%20de
%20contar
%20con
%20usted
%20como
%20aliado
%20comercial." ><button class="btn-6">Satisfaccion</a><br>

        <div style="text-align: center; background-color: lightyellow; color: red;">
   <a href="listado_completo_clientes.php?
id_cliente=<?php echo $row['id_cliente'] ?>& 
nombres=<?php    echo $row['nombres'] ?>& 
tipo=<?php echo $row2['tipo'] ?>& 
cedula=<?php echo $row['cedula'] ?>& 
zona=<?php echo $row['zona'] ?>& 
direccion=<?php echo $row['direccion'] ?>& 
telefono=<?php echo $row['telefono'] ?>& 
nombre=<?php echo $row['vendedor'] ?>&
celular=<?php echo $row3['celular'] ?>    "> <font size="2px" face="verdana" color="black" align = "center"><button class="btn-6">Listas</a><br>
        <div style="text-align: center; background-color: lightyellow; color: red;">
<font size="2px" face="verdana" color="black" align = "center"><div style="text-align: center; background-color: lightyellow; color: red;">
<a href="historial_pago_cliente.php?
id_cliente=<?php echo $row['id_cliente'] ?>& 
nombres=<?php    echo $row['nombres'] ?>& 
cedula=<?php echo $row['cedula'] ?>& 
zona=<?php echo $row['zona'] ?>& 
direccion=<?php echo $row['direccion'] ?>& 
telefono=<?php echo $row['telefono'] ?>& 
nombre=<?php echo $row['vendedor'] ?>&
celular=<?php echo $row3['celular'] ?>    "> <font size="2px" face="verdana" color="black" align = "center"><button class="btn-6">Historia</a><br>

  <font size="2px" face="verdana" color="black" align = "center"><div style="text-align: center; background-color:lightblue ; color: red;">

<a href="buscar_pedidos_pendientes.php?id_cliente=<?php echo $row['id_cliente'] ?>&nombres=<?php echo $row['nombres'] ?>&cedula=<?php echo $row['cedula'] ?>&zona=<?php echo $row['zona'] ?>&id_vendedor=<?php echo $row['id_vendedor'] ?>&vendedor=<?php echo $row['vendedor'] ?>&direccion=<?php echo $row['direccion'] ?>&telefono=<?php echo $row['telefono'] ?>&nombre=<?php echo $row['vendedor'] ?>&celular=<?php echo $row3['celular'] ?>    "> <font size="2px" face="verdana" color="black" align = "center"><button class="btn-6">Pedidos</a>

    <div style="text-align: center; background-color: lightyellow; color: red;">
<?php 
$usuario=$row2['usuario'];
$clave=$row2['clave'];
 ?>

  <a align = "center" href="https://api.whatsapp.com/send?phone=<?php echo $row3['celular'];?>&text=SALUDOS amigos,%20<?php echo $row['nombres'];?>%20Estimado, <?php echo $row['apellidos'];?>
%20Adjuntamos nuestra direccion google map 
%20https://maps.app.goo.gl/Xg1rdpSo5s53E2AG8
%20
%20Alli
%20Podras
%20hacer
%20tus
%20Retiros,

%20te invitamos ademas a visitar nuestro portal www.one4cars.com 
%20,
%20e
%20ingresar
%20al
%20Area
%20Comercios
%20con su
%20%20%20LOGIN : <?php echo $row2['usuario'];?>
%20%20%20%20PASSWORD :
%20<?php echo $row2['clave'];?>
%20alli encontraras los listados de Precio,
%20tus Facturas Pendientes,
%20Historial de Facturas y estadisticas muy utiles,
%20Te invito a revisar y actualizar tu inventario con nuestros productos,
%20que en cuanto a Garantia, Precio y Calidad, 
%20Tenemos la mejor Oferta,
%20Cualquier
%20comentario acerca de la plataforma sera bien recibido,
%20estamos
%20muy
%20contentos
%20de
%20contar
%20con
%20usted
%20como
%20aliado
%20comercial.
%20un abrazo y Exitos" ><font size="1px" face="verdana" color="black" align = "center">    <button class="btn-6">Google map</a><br>    
 <a  href="reporte_devoluciones_productos_clientes.php?
id_cliente=<?php echo $row['id_cliente'] ?>& 
nombres=<?php    echo $row['nombres'] ?>& 
telefono=<?php echo $row['telefono'] ?>& 
cedula=<?php echo $row['cedula'] ?>& 
zona=<?php echo $row['zona'] ?>&
id_vendedor=<?php echo $row['id_vendedor'] ?>&
vendedor=<?php echo $row['vendedor'] ?>& 
direccion=<?php echo $row['direccion'] ?>& 
nombre=<?php echo $row['vendedor'] ?>&
celular=<?php echo $row3['celular'] ?> "><font color ="black" size="2px">      <button class="btn-6">  Devoluciones</a>  
<td>
   <div class="ocultar-al-imprimir" id="Imprimir" style="text-align: center; background-color: lightgreen; color: red;">
      
<font size="2px" face="verdana" color="black" align = "center"><div style="text-align: center; background-color:lightyellow ; color: red;">
<a href="elegir_precio.php?
id_cliente=<?php echo $row['id_cliente'] ?>&
vendedor=<?php echo $row2['vendedor'] ?>&  
tipo=<?php echo $row2['tipo'] ?>&   
nombres=<?php    echo $row['nombres'] ?>& 
telefono=<?php echo $row['telefono'] ?>& 
cedula=<?php echo $row['cedula'] ?>& 
zona=<?php echo $row['zona'] ?>&
id_vendedor=<?php echo $row['id_vendedor'] ?>&
direccion=<?php echo $row['direccion'] ?>& 
nombre=<?php echo $row['vendedor'] ?>&
celular=<?php echo $row3['celular'] ?>            "> <font size="2px" face="verdana" color="black" align = "center"><button class="btn-6">Facturar Nuevo</a><br><b>


 <font size="2px" face="verdana" color="black" align = "center"><div style="text-align: center; background-color:lightyellow ; color: red;">
<a href="elegir_producto.php?
id_cliente=<?php echo $row['id_cliente'] ?>& 
nombres=<?php    echo $row['nombres'] ?>& 
telefono=<?php echo $row['telefono'] ?>& 
cedula=<?php echo $row['cedula'] ?>& 
zona=<?php echo $row['zona'] ?>&
id_vendedor=<?php echo $row['id_vendedor'] ?>&
vendedor=<?php echo $row2['vendedor'] ?>& 
direccion=<?php echo $row['direccion'] ?>& 
nombre=<?php echo $row['vendedor'] ?>&
celular=<?php echo $row3['celular'] ?>            "> <font size="2px" face="verdana" color="red" align = "center"><button class="btn-6">Facturar/  Oferta </a><br>

 
  <font size="2px" face="verdana" color="black" align = "center"><div style="text-align: center; background-color:lightblue ; color: red;">
<a href="buscar_facturas_pendientes.php?id_cliente=<?php echo $row['id_cliente'] ?>&tipo=<?php echo $row2['tipo'] ?>&nombres=<?php echo $row['nombres'] ?>&cedula=<?php echo $row['cedula'] ?>&zona=<?php echo $row['zona'] ?>&id_vendedor=<?php echo $row2['id_vendedor'] ?>&vendedor=<?php echo $row2['vendedor'] ?>&direccion=<?php echo $row['direccion'] ?>&telefono=<?php echo $row['telefono'] ?>&nombre=<?php echo $row2['vendedor'] ?>&celular=<?php echo $row3['celular'] ?>    "> <font size="2px" face="verdana" color="black" align = "center"><button class="btn-6">Pendientes</a><br>
<div style="text-align: center; background-color: lightyellow; color: red;">
    <font size="2px" face="verdana" color="black" align = "center"><div style="text-align: center; background-color:lightyellow ; color: red;">
<a href="buscar_facturas.php?
id_cliente=<?php echo $row['id_cliente'] ?>& 
      tipo=<?php echo $row2['tipo'] ?>&       
      nombres=<?php    echo $row['nombres'] ?>& 
telefono=<?php echo $row['telefono'] ?>& 
cedula=<?php echo $row['cedula'] ?>& 
tipo=<?php echo $row2['tipo'] ?>& 
zona=<?php echo $row['zona'] ?>&
id_vendedor=<?php echo $row['id_vendedor'] ?>&
vendedor=<?php echo $row['vendedor'] ?>& 
direccion=<?php echo $row['direccion'] ?>& 
nombre=<?php echo $row['vendedor'] ?>&
celular=<?php echo $row3['celular'] ?>            "> <font size="2px" face="verdana" color="red" align = "center"><button class="btn-6">Procesadas</a><br>
 
            <font size="2px" face="verdana" color="black" align = "center"><div style="text-align: center; background-color: lightyellow; color: red;"> <p class="rep_list">
      <a href="crear_registro_mercancia_dañada.php?
id_cliente=<?php echo $row['id_cliente'] ?>& 
nombres=<?php    echo $row['nombres'] ?>& 
telefono=<?php echo $row['telefono'] ?>& 
cedula=<?php echo $row['cedula'] ?>& 
zona=<?php echo $row['zona'] ?>&
id_vendedor=<?php echo $row['id_vendedor'] ?>&
vendedor=<?php echo $row['vendedor'] ?>& 
direccion=<?php echo $row['direccion'] ?>& 
nombre=<?php echo $row['vendedor'] ?>&
celular=<?php echo $row3['celular'] ?>            "><font size="2px" face="verdana" color="black" align = "center"><button class="btn-6">Devolucion</a>

<div style="text-align: center; background-color: lightyellow; color: red;">
<a href="reporte_facturas_clientes.php?
id_cliente=<?php echo $row['id_cliente'] ?>& 
nombres=<?php    echo $row['nombres'] ?>& 
cedula=<?php echo $row['cedula'] ?>& 
zona=<?php echo $row['zona'] ?>&
id_vendedor=<?php echo $row['id_vendedor'] ?>&
vendedor=<?php echo $row['vendedor'] ?>& 
direccion=<?php echo $row['direccion'] ?>& 
telefono=<?php echo $row['telefono'] ?>& 
nombre=<?php echo $row['vendedor'] ?>&
celular=<?php echo $row3['celular'] ?>    "> <font size="2px" face="verdana" color="black" align = "center"><button class="btn-6">Estado Cuenta</a><br> 


        <div style="text-align: center; background-color: lightyellow; color: red;">
 
    <a href="ventas_productos_clientes.php?
id_cliente=<?php echo $row['id_cliente'] ?>& 
nombres=<?php    echo $row['nombres'] ?>& 
cedula=<?php echo $row['cedula'] ?>& 
zona=<?php echo $row['zona'] ?>& 
direccion=<?php echo $row['direccion'] ?>& 
telefono=<?php echo $row['telefono'] ?>& 
nombre=<?php echo $row['vendedor'] ?>&
celular=<?php echo $row3['celular'] ?>    "> <font size="2px" face="verdana" color="black" align = "center"><button class="btn-6">Venta/Productos</a><br>

        <div style="text-align: center; background-color: lightyellow; color: red;">
    <a href="lista_precios_general_sin_venta.php?
id_cliente=<?php echo $row['id_cliente'] ?>& 
nombres=<?php    echo $row['nombres'] ?>& 
cedula=<?php echo $row['cedula'] ?>& 
zona=<?php echo $row['zona'] ?>& 
direccion=<?php echo $row['direccion'] ?>& 
telefono=<?php echo $row['telefono'] ?>& 
nombre=<?php echo $row['vendedor'] ?>&
celular=<?php echo $row3['celular'] ?>    "> <font size="2px" face="verdana" color="black" align = "center"><button class="btn-6">Sin Venta</a><br>



        <div style="text-align: center; background-color: lightyellow; color: red;">
   <a href="lista_precios_general_con_venta.php?
id_cliente=<?php echo $row['id_cliente'] ?>& 
nombres=<?php    echo $row['nombres'] ?>& 
cedula=<?php echo $row['cedula'] ?>& 
zona=<?php echo $row['zona'] ?>& 
direccion=<?php echo $row['direccion'] ?>& 
telefono=<?php echo $row['telefono'] ?>& 
nombre=<?php echo $row['vendedor'] ?>&
celular=<?php echo $row3['celular'] ?>    "> <font size="2px" face="verdana" color="black" align = "center"><button class="btn-6"> Con Venta</a><br>

        <div style="text-align: center; background-color: lightyellow; color: red;">

       <a href="reporte_lineas_por_clientes.php?
id_cliente=<?php echo $row['id_cliente'] ?>& 
nombres=<?php    echo $row2['nombres'] ?>& 
id_vendedor=<?php    echo $row['id_vendedor'] ?>&
cedula=<?php echo $row['cedula'] ?>& 
zona=<?php echo $row['zona'] ?>& 
direccion=<?php echo $row['direccion'] ?>& 
telefono=<?php echo $row['telefono'] ?>& 
nombre=<?php echo $row['vendedor'] ?>&
celular=<?php echo $row3['celular'] ?>    "> <font size="2px" face="verdana" color="black" align = "center"><button class="btn-6"> Venta Lineas</a><br>




  






</tr>

<?php }}  
}} ?>










  




        <?php 

 ?>
 


    
      <?php
      
       
  ?>


 
    </td>

    </tr>
    <?php
    
    ?>
<tr class='table-row'>
    








 </div>



<?php 

    if ( isset($_SESSION['factura_guardada']) && $_SESSION['factura_guardada'] == "si" ) {

      unset($_SESSION['factura_guardada']);
      unset($_SESSION['descuento']);

        echo "<script>

    $.confirm({
      title: 'Mensaje',
      content: '<span style=color:green>Datos guardado con éxito.</span>',
      autoClose: 'Cerrar|3000',
      buttons: {
          Cerrar: function () {
            
          }
      }
    
    });</script>";

    }

?>

<?php 

    if ( isset($_SESSION['factura_anulada']) && $_SESSION['factura_anulada'] == "si" ) {

      unset($_SESSION['factura_anulada']);
      
        echo "<script>

    $.confirm({
      title: 'Mensaje',
      content: '<span style=color:green>Factura anulado con éxito.</span>',
      autoClose: 'Cerrar|3000',
      buttons: {
          Cerrar: function () {
            
          }
      }
    
    });</script>";

    }

?>

<form name='frmSearch' action='' method='post'>
<div style='text-align:right;margin:20px 0px;'>

<!--<input type='text' name='search[keyword]' value="<?php echo $search_keyword; ?>" id='keyword' maxlength='25'>-->






<table class="table table-bordered table-hover">  
  <thead>
  <tr class='th_color'>
    
    

  </tr>
  </thead>

  <tbody id='table-body'>







 

              



  



      <?php
      ?>
      
      <?php
      ?>

      <?php
      
        


      ?>
    </td>


    <?php

    ?>

  
</body>
</html>
<?php 
require_once('../panimport/coneccion/conexion.php');



 
  $search_keyword = '';
  if(!empty($_POST['search']['keyword'])) {
    $search_keyword = $_POST['search']['keyword'];
  }
 $sql = 'SELECT * FROM tab_facturas  WHERE (nro_factura LIKE :keyword OR fecha_reg LIKE :keyword OR total LIKE :keyword OR descuento LIKE :keyword OR total_desc LIKE :keyword)   AND entregada = "NO"  and anulado= "no"  AND vendedor <> "MANUEL FERRAZ" ORDER BY ZONA DESC ';
   $sql6="UPDATE tab_facturas AS c  INNER JOIN tab_clientes as v on c.id_cliente=v.id_cliente set c.direcciongoogle=v.direcciongooglemap ";
$query = $pdo_conn->query($sql6); 


  /* Pagination Code starts */
  $per_page_html = '';
  $page = 1;
  $start=0;
  if(!empty($_POST["page"])) {
    $page = $_POST["page"];
    $start=($page-1) * NRO_REGISTROS;
  }
  $limit=" limit " . $start . "," . NRO_REGISTROS;
  $pagination_statement = $pdo_conn->prepare($sql);
  $pagination_statement->bindValue(':keyword', '%' . $search_keyword . '%', PDO::PARAM_STR);
  $pagination_statement->execute();

  $row_count = $pagination_statement->rowCount();
  if(!empty($row_count)){
    $per_page_html .= "<div style='text-align:center;margin:20px 0px;'>";
    $page_count=ceil($row_count/NRO_REGISTROS);
    if($page_count>1) {
      for($i=1;$i<=$page_count;$i++){
        if($i==$page){
          $per_page_html .= '<input type="submit" name="page" value="' . $i . '" class="btn-page current" />';
        } else {
          $per_page_html .= '<input type="submit" name="page" value="' . $i . '" class="btn-page" />';
        }
      }
    }
    $per_page_html .= "</div>";
  }
  
  $query = $sql.$limit;
  $pdo_statement = $pdo_conn->prepare($query);
  $pdo_statement->bindValue(':keyword', '%' . $search_keyword . '%', PDO::PARAM_STR);
  $pdo_statement->execute();
  $resultados = $pdo_statement->fetchAll();


  $sql3='update tab_facturas a set a.comision_cliente_nuevo = a.comision*0.02   where fecha_reg = (select min(fecha_reg) from tab_facturas b where a.id_cliente = b.id_cliente )';
        $query2 = $pdo_conn -> prepare($sql3); 
        $query2 -> execute(); 
        $results = $query2 -> fetchAll(PDO::FETCH_OBJ);

  $sql4='update tab_facturas a set a.comision_por_despacho = ROUND(a.total_desc*0.02, 2)   where zona = "LA GUAIRA" OR ZONA="HIGUEROTE"';
        $query2 = $pdo_conn -> prepare($sql4); 
        $query2 -> execute(); 
        $results = $query2 -> fetchAll(PDO::FETCH_OBJ);
?>




  </thead>


  <tbody id='table-body'>
  <?php
  $datetime = new DateTime();
  $fechaActual = date('Y-m-d');

  $total_comision=0;
  $total_por_cobrar_panimport=0;
  $total_comision_linea=0;    
  if(!empty($resultados)) {
    foreach($resultados as $row) {

      /*
      $valores[0], año
      $valores[1], mes
      $valores[2], dia
      */

  $valores_fecha_reg = explode('-', $row2 ['fecha_reg']);
  $fecha_reg=$valores_fecha_reg[2]."-".$valores_fecha_reg[1]."-".$valores_fecha_reg[0];
  $nombre=$row2 ['vendedor'];
  $total_comision_linea=$row ['comision_cliente_nuevo']+$row ['comision_por_despacho']+$row  ['comision'];
  $total_por_cobrar_panimport=$total_por_cobrar_panimport+$row ['total_desc'];
  $total_comision=$total_comision+$total_comision_linea;
  $datetime1 = date_create($fecha_reg);
  $datetime2 = date_create($fechaActual);
  $contador = date_diff($datetime1, $datetime2);
    $differenceFormat = '%a';
    ?>



  


              <?php $dias_pago= $contador->format($differenceFormat); ?>


        <?php 

 ?>
 


    
      <?php
      
        if($row  ['anulado']=='no'){

          $id_factura_anular=$row  ['id_factura'];
          $nro_factura=$row  ['nro_factura'];
  

  ?>
          <div style="text-align: center; background-color: lightcoral; color: red;"><?php 

      
        }else{

          echo "";
}


      ?>
    </td>

    </tr>
    <?php
    }
    ?>
<form name='frmSearch' action='' method='post'>
<div style='text-align:right;margin:20px 0px;'>

<!--<input type='text' name='search[keyword]' value="<?php echo $search_keyword; ?>" id='keyword' maxlength='25'>-->






<table class="table table-bordered table-hover">  
  <thead>
  <tr class='th_color'>
    

  </tr>
  </thead>

  <tbody id='table-body'>



  
    <td>
<tr class='table-row'>
    





    <?php if($nombre!=='OFICINA'){; ?>    


          <?php }} ?>

  
  


 </div>
        <tr class='table-row'>
        <td><?php echo  ""; ?></td>
        <td><?php echo  ""; ?></td>  
      <td align="center"> <b><?php echo  ""; ?></td>          
                <td><div ><?php echo  ""; ?></div></td>
        <td><?php echo  ""; ?></td>  

        </tr> 
<script>

function Validar3(id_cliente, nombre)
{

$.confirm({
title: 'Mensaje',
content: '¿Confirma en editar <br/> el cliente '+nombre+'?',
animation: 'scale',
closeAnimation: 'zoom',
buttons: {
    confirm: {
        text: 'Si',
        btnClass: 'btn-orange',

           action: function(){

           window.location.href="clientes_editar_vendedor.php?id_cliente="+id_cliente;           
             
           } // action: function(){

    }, // confirm: {

    cancelar: function(){
              
    } // cancelar: function()
    
  } // buttons
  
}); // $.confirm

}
function Validar5(id_vendedor, nombre)
{

$.confirm({
title: 'Mensaje',
content: '¿Confirma en editar La Comision de <br/> el Vendedor '+nombre+'?',
animation: 'scale',
closeAnimation: 'zoom',
buttons: {
    confirm: {
        text: 'Si',
        btnClass: 'btn-orange',

           action: function(){

           window.location.href="vendedores_comision_editar.php?id_vendedor="+id_vendedor;           
             
           } // action: function(){

    }, // confirm: {

    cancelar: function(){
              
    } // cancelar: function()
    
  } // buttons
  
}); // $.confirm

}

// Eliminar cliente
function Validar4(id_vendedor, nombre)
{

$.confirm({
title: 'Mensaje',
content: '¿Confirma en eliminar <br/> el cliente '+nombre+'?',
animation: 'scale',
closeAnimation: 'zoom',
buttons: {
    confirm: {
        text: 'Si',
        btnClass: 'btn-orange',

           action: function(){

           window.location.href="vendedores_eliminar_validar.php?nombre="+nombre;           
             
           } // action: function(){

    }, // confirm: {

    cancelar: function(){
              
    } // cancelar: function()
    
  } // buttons
  
}); // $.confirm

}

</script>

<?php 

    if ( isset($_SESSION['factura_guardada']) && $_SESSION['factura_guardada'] == "si" ) {

      unset($_SESSION['factura_guardada']);
      unset($_SESSION['descuento']);

        echo "<script>

    $.confirm({
      title: 'Mensaje',
      content: '<span style=color:green>Datos guardado con éxito.</span>',
      autoClose: 'Cerrar|3000',
      buttons: {
          Cerrar: function () {
            
          }
      }
    
    });</script>";

    }

?>

<?php 

    if ( isset($_SESSION['factura_anulada']) && $_SESSION['factura_anulada'] == "si" ) {

      unset($_SESSION['factura_anulada']);
      
        echo "<script>

    $.confirm({
      title: 'Mensaje',
      content: '<span style=color:green>Factura anulado con éxito.</span>',
      autoClose: 'Cerrar|3000',
      buttons: {
          Cerrar: function () {
            
          }
      }
    
    });</script>";

    }

?>


 <div class="productodato">
   <?php

      // echo "<b>Total Ganancia: </b>".number_format($total_ganacia,2,',','.');

    ?>
  </div>  

</div>  

</div>

<br/>

<div class="form-horizontal">

  <div class="form-group">

    <div class="usuario3">

    </div>

  </div> <!-- class="form-group" -->  

</div>

</div> <!-- class="container" -->   
</body>
</html>
