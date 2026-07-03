<!-- Styler -->
<style type="text/css">
td, div {
	font-family: "Arial","​Helvetica","​sans-serif";
}
.datagrid-header-row * {
	font-weight: bold;
}
.messager-window * a:focus, .messager-window * span:focus {
	color: blue;
	font-weight: bold;
}
.daterangepicker * {
	font-family: "Source Sans Pro","Arial","​Helvetica","​sans-serif";
	box-sizing: border-box;
}
.glyphicon	{font-family: "Glyphicons Halflings"}
</style>

<?php 
	// buat tanggal sekarang
	$tanggal = date('Y-m-d');
?>

<!-- Data Grid -->
<table id="dg" 
class="easyui-datagrid"
title="Data Anggota Koperasi" 
style="width:auto; height: auto;" 
url="<?php echo site_url('anggota/ajaxList'); ?>" 
pagination="true" rownumbers="true" 
fitColumns="true" singleSelect="true" collapsible="true"
sortName="id" sortOrder="asc"
toolbar="#tb"
striped="true">
<thead>
	<tr>
		<th data-options="field:'id', sortable:'true',halign:'center', align:'center'" hidden="true">ID</th>
		<th data-options="field:'photo', width:'10', halign:'center', align:'center'">Foto</th>
		<th data-options="field:'id_anggota', width:'15', halign:'center', align:'center'">ID Anggota</th>
		<th data-options="field:'identitas', width:'15', halign:'center', align:'center'">Username</th>
		<th data-options="field:'nama', width:'25', halign:'center', align:'left'">Nama Lengkap</th>
		<th data-options="field:'jk', width:'10', halign:'center', align:'center'">L/P</th>
		<th data-options="field:'departement', width:'15', halign:'center', align:'left'">Departement</th>
		<th data-options="field:'tgl_daftar', width:'15', halign:'center', align:'center'">Tgl Registrasi</th>
		<th data-options="field:'aktif', width:'10', halign:'center', align:'center'">Aktif</th>
		<!-- hidden fields for form load -->
		<th data-options="field:'tmp_lahir'" hidden="true"></th>
		<th data-options="field:'tgl_lahir'" hidden="true"></th>
		<th data-options="field:'status'" hidden="true"></th>
		<th data-options="field:'agama'" hidden="true"></th>
		<th data-options="field:'pekerjaan'" hidden="true"></th>
		<th data-options="field:'alamat'" hidden="true"></th>
		<th data-options="field:'kota'" hidden="true"></th>
		<th data-options="field:'notelp'" hidden="true"></th>
		<th data-options="field:'jabatan_id'" hidden="true"></th>
	</tr>
</thead>
</table>

<!-- Toolbar -->
<div id="tb" style="height: 35px;">
	<div style="vertical-align: middle; display: inline; padding-top: 15px;">
		<a href="javascript:void(0)" class="easyui-linkbutton" iconCls="icon-add" plain="true" onclick="create()">Tambah </a>
		<a href="javascript:void(0)" class="easyui-linkbutton" iconCls="icon-edit" plain="true" onclick="update()">Edit</a>
		<a href="javascript:void(0)" class="easyui-linkbutton" iconCls="icon-cancel" plain="true" onclick="hapus()">Hapus</a>
		<a href="<?php echo site_url('anggota/import'); ?>" class="easyui-linkbutton" iconCls="icon-add" plain="true">Import Excel</a>
	</div>
	<div class="pull-right" style="vertical-align: middle;">
		<span>Cari Nama / ID :</span>
		<input name="cari_nama" id="cari_nama" size="22" style="line-height:25px;border:1px solid #ccc;">
		<a href="javascript:void(0);" id="btn_filter" class="easyui-linkbutton" iconCls="icon-search" plain="false" onclick="doSearch()">Cari</a>
		<a href="javascript:void(0);" class="easyui-linkbutton" iconCls="icon-clear" plain="false" onclick="clearSearch()">Hapus Filter</a>
	</div>
</div>

<!-- Dialog Form -->
<div id="dialog-form" class="easyui-dialog" show="blind" hide="blind" modal="true" resizable="false" style="width:550px; height:520px; padding-left:20px; padding-top:20px; " closed="true" buttons="#dialog-buttons" style="display: none;">
	<form id="form" method="post" enctype="multipart/form-data" novalidate>
		<table style="width:100%">
			<tr>
				<td>
					<table>
						<tr style="height:35px">
							<td>Nama Lengkap</td>
							<td>:</td>
							<td>
								<input id="nama" name="nama" class="easyui-validatebox" required="true" style="width:170px; height:20px">
							</td>	
						</tr>
						<tr style="height:35px">
							<td>Username</td>
							<td>:</td>
							<td>
								<input id="identitas" name="identitas" class="easyui-validatebox" required="true" style="width:170px; height:20px">
							</td>	
						</tr>
						<tr style="height:35px">
							<td>Jenis Kelamin</td>
							<td>:</td>
							<td>
								<select id="jk" name="jk" class="easyui-validatebox" required="true" style="width:175px; height:25px">
									<option value="L">Laki-laki</option>
									<option value="P">Perempuan</option>
								</select>
							</td>	
						</tr>
						<tr style="height:35px">
							<td>Tempat Lahir</td>
							<td>:</td>
							<td>
								<input id="tmp_lahir" name="tmp_lahir" class="easyui-validatebox" required="true" style="width:170px; height:20px">
							</td>	
						</tr>
						<tr style="height:35px">
							<td>Tanggal Lahir</td>
							<td>:</td>
							<td>
								<input type="date" id="tgl_lahir" name="tgl_lahir" class="easyui-validatebox" required="true" style="width:175px; height:25px">
							</td>	
						</tr>
						<tr style="height:35px">
							<td>Status Pernikahan</td>
							<td>:</td>
							<td>
								<select id="status" name="status" style="width:175px; height:25px">
									<option value="Belum Kawin">Belum Kawin</option>
									<option value="Kawin">Kawin</option>
									<option value="Cerai Hidup">Cerai Hidup</option>
									<option value="Cerai Mati">Cerai Mati</option>
									<option value="Lainnya">Lainnya</option>
								</select>
							</td>	
						</tr>
						<tr style="height:35px">
							<td>Departement</td>
							<td>:</td>
							<td>
								<select id="departement" name="departement" style="width:175px; height:25px">
									<option value="Produksi BOPP">Produksi BOPP</option>
									<option value="Produksi Slitting">Produksi Slitting</option>
									<option value="WH">WH</option>
									<option value="QA">QA</option>
									<option value="HRD">HRD</option>
									<option value="GA">GA</option>
									<option value="Purchasing">Purchasing</option>
									<option value="Accounting">Accounting</option>
									<option value="Engineering">Engineering</option>
								</select>
							</td>	
						</tr>
						<tr style="height:35px">
							<td>Pekerjaan</td>
							<td>:</td>
							<td>
								<select id="pekerjaan" name="pekerjaan" style="width:175px; height:25px">
									<?php foreach ($pekerjaan as $kerja) {
										echo '<option value="'.$kerja->jenis_kerja.'">'.$kerja->jenis_kerja.'</option>';
									} ?>
								</select>
							</td>	
						</tr>
					</table>
				</td>
				<td>
					<table>
						<tr style="height:35px">
							<td>Agama</td>
							<td>:</td>
							<td>
								<select id="agama" name="agama" style="width:175px; height:25px">
									<option value="Islam">Islam</option>
									<option value="Katolik">Katolik</option>
									<option value="Protestan">Protestan</option>
									<option value="Hindu">Hindu</option>
									<option value="Budha">Budha</option>
									<option value="Lainnya">Lainnya</option>
								</select>
							</td>	
						</tr>
						<tr style="height:35px">
							<td>Alamat</td>
							<td>:</td>
							<td>
								<textarea id="alamat" name="alamat" required="true" style="width:170px; height:45px"></textarea>
							</td>	
						</tr>
						<tr style="height:35px">
							<td>Kota</td>
							<td>:</td>
							<td>
								<input id="kota" name="kota" class="easyui-validatebox" required="true" style="width:170px; height:20px">
							</td>	
						</tr>
						<tr style="height:35px">
							<td>No Telepon / HP</td>
							<td>:</td>
							<td>
								<input id="notelp" name="notelp" style="width:170px; height:20px">
							</td>	
						</tr>
						<tr style="height:35px">
							<td>Tgl Registrasi</td>
							<td>:</td>
							<td>
								<input type="date" id="tgl_daftar" name="tgl_daftar" class="easyui-validatebox" required="true" value="<?php echo $tanggal;?>" style="width:175px; height:25px">
							</td>	
						</tr>
						<tr style="height:35px">
							<td>Jabatan</td>
							<td>:</td>
							<td>
								<select id="jabatan_id" name="jabatan_id" class="easyui-validatebox" required="true" style="width:175px; height:25px">
									<option value="2">Anggota</option>
									<option value="1">Pengurus</option>
								</select>
							</td>	
						</tr>
						<tr style="height:35px">
							<td>Password</td>
							<td>:</td>
							<td>
								<input type="password" id="pass_word" name="pass_word" style="width:170px; height:20px"><br>
								<small id="pwd-help" style="color:gray">Kosongkan jika tidak diubah.</small>
							</td>	
						</tr>
						<tr style="height:35px">
							<td>Aktif</td>
							<td>:</td>
							<td>
								<select id="aktif" name="aktif" class="easyui-validatebox" required="true" style="width:175px; height:25px">
									<option value="Y">Aktif</option>
									<option value="N">Non Aktif</option>
								</select>
							</td>	
						</tr>
					</table>
				</td>
			</tr>
			<tr>
				<td colspan="2">
					<div style="margin-top:10px;">
						Foto Profil: <input type="file" name="file_pic" id="file_pic" accept="image/*" />
					</div>
				</td>
			</tr>
		</table>
	</form>
</div>

<!-- Dialog Button -->
<div id="dialog-buttons">
	<a href="javascript:void(0)" class="easyui-linkbutton" iconCls="icon-ok" onclick="save()">Simpan</a>
	<a href="javascript:void(0)" class="easyui-linkbutton" iconCls="icon-cancel" onclick="javascript:jQuery('#dialog-form').dialog('close')">Batal</a>
</div>

<script type="text/javascript">
var url;

$(document).ready(function() {
	$("#cari_nama").keyup(function(event){
		if(event.keyCode == 13){
			$("#btn_filter").click();
		}
	});
});

function doSearch(){
	$('#dg').datagrid('load',{
		cari_nama: $('#cari_nama').val()
	});
}

function clearSearch(){
	$('#cari_nama').val('');
	doSearch();
}

function create(){
	$('#dialog-form').dialog('open').dialog('setTitle','Tambah Data Anggota');
	$('#form').form('clear');
	$('#pwd-help').html('Isi password untuk anggota baru.');
	$('#tgl_daftar').val('<?php echo $tanggal;?>');
	url = '<?php echo site_url('anggota/create'); ?>';
}

function update(){
	var row = jQuery('#dg').datagrid('getSelected');
	if(row){
		jQuery('#dialog-form').dialog('open').dialog('setTitle','Edit Data Anggota');
		jQuery('#form').form('load',row);
		$('#pass_word').val('');
		$('#pwd-help').html('Kosongkan password jika tidak ingin diubah.');
		url = '<?php echo site_url('anggota/update'); ?>/' + row.id;
	}else {
		$.messager.show({
			title:'<div><i class="fa fa-warning"></i> Peringatan !</div>',
			msg: '<div class="text-red"><i class="fa fa-ban"></i> Maaf, Data harus dipilih terlebih dahulu </div>',
			timeout:2000,
			showType:'slide'
		});
	}
}

function save() {
	var isValid = $('#form').form('validate');
	if (isValid) {
		// handle file uploads via FormData
		var formData = new FormData($('#form')[0]);
		$.ajax({
			type	: "POST",
			url: url,
			data	: formData,
			async: false,
			cache: false,
			contentType: false,
			processData: false,
			success	: function(result){
				var result = (typeof result === 'string') ? JSON.parse(result) : result;
				$.messager.show({
					title:'<div><i class="fa fa-info"></i> Informasi</div>',
					msg: result.msg,
					timeout:2000,
					showType:'slide'
				});
				if(result.ok) {
					jQuery('#dialog-form').dialog('close');
					$('#dg').datagrid('reload');
				}
			}
		});
	} else {
		$.messager.show({
			title:'<div><i class="fa fa-info"></i> Informasi</div>',
			msg: '<div class="text-red"><i class="fa fa-ban"></i> Maaf, Lengkapi seluruh pengisian data.</div>',
			timeout:2000,
			showType:'slide'
		});
	}
}

function hapus(){  
	var row = $('#dg').datagrid('getSelected');  
	if (row){ 
		$.messager.confirm('Konfirmasi','Apakah Anda akan menghapus data anggota: <code>' + row.nama + '</code> ?',function(r){  
			if (r){  
				$.ajax({
					type	: "POST",
					url		: "<?php echo site_url('anggota/delete'); ?>",
					data	: 'id='+row.id,
					success	: function(result){
						var result = (typeof result === 'string') ? JSON.parse(result) : result;
						$.messager.show({
							title:'<div><i class="fa fa-info"></i> Informasi</div>',
							msg: result.msg,
							timeout:2000,
							showType:'slide'
						});
						if(result.ok) {
							$('#dg').datagrid('reload');
						}
					},
					error : function (){
						$.messager.show({
							title:'<div><i class="fa fa-warning"></i> Peringatan !</div>',
							msg: '<div class="text-red"><i class="fa fa-ban"></i> Maaf, Terjadi kesalahan koneksi, silahkan muat ulang !</div>',
							timeout:2000,
							showType:'slide'
						});
					}
				});  
			}  
		}); 
	}  else {
		$.messager.show({
			title:'<div><i class="fa fa-warning"></i> Peringatan !</div>',
			msg: '<div class="text-red"><i class="fa fa-ban"></i> Maaf, Data harus dipilih terlebih dahulu </div>',
			timeout:2000,
			showType:'slide'
		});	
	}
}
</script>
