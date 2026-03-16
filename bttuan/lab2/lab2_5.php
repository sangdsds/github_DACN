<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>lab 2_5</title>
</head>

<body>
<?php
	// include("lab2_5a.php");
	

	if(isset($x))
		echo "Giá trị của x là: $x";
	else
		echo "Biến x không tồn tại";

	
?>
<?php
echo "<br>Kết quả xuất ra là rỗng do biến x không có giá trị. Vì dòng 10 lấy dữ liệu từ link file lab2_5a.php nếu Comment thì sẽ không lấy được dữ liệu nữa";
	?>
</body>
</html>