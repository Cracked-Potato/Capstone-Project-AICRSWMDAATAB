<!DOCTYPE html>
<head>
<meta charset =”UTF-8”>
<title>form </title>
</head>
<body>
<div class =”container”>
<h2> Submit Data </h2>
<form action=’’ method=”POST”>
<div class=”form_group”>
<label for = “int_a”> Integer A: </label>
<input type”number” id= int_a” name=”int_a” required >
</div>
<div class=”form_group”>
<label for = “int_b”> Integer B: </label>
<input type”number” id= int_b” name=”int_b” required >
</div>
<div class=”form_group”>
<label for = “string_c”> String C: : </label>
<input type”text” id=”string_c” name=”string_c” required >
</div>
<button type = “submit”> Submit </button>
</form>
<?php if (!empty($message)) : ?>
<div class= “response”>
<?php echo $message; ?>
</div>
<?php endif ; ?>
</div>
</body>
</html>
